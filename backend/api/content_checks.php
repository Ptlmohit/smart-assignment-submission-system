<?php
// Content checks for uploaded assignments:
//   1. read the text out of a PDF / DOCX
//   2. check the document matches the assignment title and subject
//   3. detect copied work (same wording as another student's submission)
//
// Tune the behaviour with the constants below.

const CC_ALLOWED_EXTENSIONS  = ['pdf', 'docx']; // only formats whose text can be read and checked
const CC_MIN_WORDS           = 30;    // fewer readable words than this = empty or unreadable document
const CC_RELEVANCE_MIN_RATIO = 0.5;   // share of title/subject keywords that must appear in the document
const CC_SIMILARITY_BLOCK    = 0.60;  // share of identical 5-word phrases at or above which a submission is blocked
const CC_MIN_SHINGLES        = 40;    // documents shorter than this are not compared for copying
const CC_SHINGLE_SIZE        = 5;
const CC_MAX_TEXT_CHARS      = 200000;

/* ---------------------------------------------------------------- text extraction */

function cc_extract_text($path, $ext) {
    try {
        $text = ($ext === 'docx') ? cc_extract_docx($path) : (($ext === 'pdf') ? cc_extract_pdf($path) : null);
    } catch (Throwable $e) {
        error_log('SASS text extraction failed: ' . $e->getMessage());
        return null;
    }
    if ($text === null) {
        return null;
    }
    $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');   // drop invalid byte sequences
    return mb_substr($text, 0, CC_MAX_TEXT_CHARS, 'UTF-8');
}

function cc_extract_docx($path) {
    if (!class_exists('ZipArchive')) {
        return null;
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return null;
    }
    $stat = $zip->statName('word/document.xml');
    if (!$stat || $stat['size'] > 20 * 1024 * 1024) {   // guard against zip bombs
        $zip->close();
        return null;
    }
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    if ($xml === false) {
        return null;
    }
    $xml = preg_replace('/<\/w:p>|<w:br[^>]*>|<w:tab[^>]*>/', ' ', $xml);
    return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function cc_extract_pdf($path) {
    // Best option: the smalot/pdfparser library (composer require smalot/pdfparser).
    $autoload = __DIR__ . '/../../vendor/autoload.php';
    if (is_file($autoload)) {
        try {
            require_once $autoload;
            $parser = new \Smalot\PdfParser\Parser();
            $text = $parser->parseFile($path)->getText();
            if (trim($text) !== '') {
                return $text;
            }
        } catch (Throwable $e) {
            error_log('SASS pdfparser failed: ' . $e->getMessage());
        }
    }
    // Fallback: a small built-in reader. It only understands simple PDFs.
    $data = @file_get_contents($path);
    if ($data === false) {
        return null;
    }
    $text = '';
    if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $data, $streams)) {
        foreach ($streams[1] as $stream) {
            $content = @gzuncompress($stream);
            if ($content === false) {
                $content = $stream;
            }
            $text .= ' ' . cc_pdf_text_from_content($content);
        }
    }
    return mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
}

function cc_pdf_text_from_content($content) {
    $out = '';
    if (!preg_match_all('/BT(.*?)ET/s', $content, $blocks)) {
        return '';
    }
    foreach ($blocks[1] as $block) {
        if (!preg_match_all('/\[(.*?)\]\s*TJ|(\((?:\\\\.|[^\\\\()])*\))\s*Tj/s', $block, $parts, PREG_SET_ORDER)) {
            continue;
        }
        foreach ($parts as $p) {
            $chunk = (isset($p[2]) && $p[2] !== '') ? $p[2] : $p[1];
            if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)|(-?\d+\.?\d*)/s', $chunk, $tokens, PREG_SET_ORDER)) {
                foreach ($tokens as $t) {
                    if (isset($t[2]) && $t[2] !== '') {
                        if ((float) $t[2] < -200) {
                            $out .= ' ';          // a large negative kerning gap is a space
                        }
                    } else {
                        $out .= cc_pdf_unescape($t[1]);
                    }
                }
            }
            $out .= ' ';
        }
    }
    return $out;
}

function cc_pdf_unescape($s) {
    $s = preg_replace_callback('/\\\\([0-7]{1,3})/', function ($m) {
        return chr(octdec($m[1]) & 0xFF);
    }, $s);
    return strtr($s, ['\\n' => "\n", '\\r' => "\r", '\\t' => "\t", '\\(' => '(', '\\)' => ')', '\\\\' => '\\']);
}

/* ---------------------------------------------------------------- words / keywords */

function cc_words($text) {
    $text = mb_strtolower($text, 'UTF-8');
    $n = preg_match_all('/[\p{L}\p{N}]+/u', $text, $m);
    return $n ? $m[0] : [];
}

function cc_keywords($title, $subject) {
    $stop = ['the', 'and', 'for', 'with', 'from', 'into', 'about', 'using', 'assignment', 'assign', 'project',
             'report', 'task', 'homework', 'lab', 'practical', 'unit', 'chapter', 'part', 'final', 'submission',
             'test', 'exam', 'work', 'sheet', 'number'];
    $keywords = [];
    foreach (cc_words($title . ' ' . $subject) as $w) {
        if (mb_strlen($w, 'UTF-8') >= 3 && !ctype_digit($w) && !in_array($w, $stop, true)) {
            $keywords[$w] = true;
        }
    }
    return array_keys($keywords);
}

/* ---------------------------------------------------------------- relevance */

// Does the document talk about the assignment? Returns ['ok', 'skipped', 'ratio', 'missing'].
function cc_relevance($title, $subject, $docWords) {
    $keywords = cc_keywords($title, $subject);
    if (count($keywords) === 0) {
        return ['ok' => true, 'skipped' => true, 'ratio' => 1.0, 'missing' => []];
    }
    $exact = [];
    $prefix6 = [];
    foreach ($docWords as $w) {
        $exact[$w] = true;
        if (mb_strlen($w, 'UTF-8') >= 6) {
            $prefix6[mb_substr($w, 0, 6, 'UTF-8')] = true;   // "normalization" ~ "normalisation"
        }
    }
    $missing = [];
    foreach ($keywords as $k) {
        if (mb_strlen($k, 'UTF-8') >= 6) {
            $found = isset($prefix6[mb_substr($k, 0, 6, 'UTF-8')]);
        } else {
            $found = isset($exact[$k]) || isset($exact[$k . 's']) || (substr($k, -1) === 's' && isset($exact[substr($k, 0, -1)]));
        }
        if (!$found) {
            $missing[] = $k;
        }
    }
    $ratio = (count($keywords) - count($missing)) / count($keywords);
    return ['ok' => $ratio >= CC_RELEVANCE_MIN_RATIO, 'skipped' => false, 'ratio' => $ratio, 'missing' => $missing];
}

/* ---------------------------------------------------------------- copy detection */

function cc_shingles($words) {
    $set = [];
    $n = count($words);
    for ($i = 0; $i + CC_SHINGLE_SIZE <= $n; $i++) {
        $set[crc32(implode(' ', array_slice($words, $i, CC_SHINGLE_SIZE)))] = true;
    }
    return $set;
}

// Looks for another student's submission for the same assignment with (nearly) the same wording.
// Phrases that appear in the assignment's own description are ignored, because students often copy the question.
// Returns null, or ['percent' => 0-100, 'submission_id' => id].
function cc_find_copy($conn, $assignment_id, $student_id, $docWords, $description) {
    $mine = cc_shingles($docWords);
    if (!empty($description)) {
        $mine = array_diff_key($mine, cc_shingles(cc_words($description)));
    }
    if (count($mine) < CC_MIN_SHINGLES) {
        return null;
    }

    $stmt = mysqli_prepare($conn, "SELECT id, submission_text FROM submissions WHERE assignment_id = ? AND student_id <> ? AND submission_text IS NOT NULL AND submission_text <> ''");
    mysqli_stmt_bind_param($stmt, "ii", $assignment_id, $student_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $best = null;
    while ($row = mysqli_fetch_assoc($result)) {
        $theirs = cc_shingles(cc_words($row['submission_text']));
        if (!empty($description)) {
            $theirs = array_diff_key($theirs, cc_shingles(cc_words($description)));
        }
        $smaller = min(count($mine), count($theirs));
        if ($smaller < CC_MIN_SHINGLES) {
            continue;
        }
        $overlap = count(array_intersect_key($mine, $theirs)) / $smaller;
        if ($overlap >= CC_SIMILARITY_BLOCK && ($best === null || $overlap > $best['percent'] / 100)) {
            $best = ['percent' => round($overlap * 100), 'submission_id' => (int) $row['id']];
        }
    }
    mysqli_stmt_close($stmt);
    return $best;
}
