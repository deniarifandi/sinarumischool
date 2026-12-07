<?php

if (!function_exists('gbk_final_score')) {
    /**
     * Final score for one student across one subject (one gradebook per term).
     *
     * MUST mirror `GradebookController`'s even-term tab (`_tab_ct_even.php`
     * -> recomputeRow()) and `ReportCardController::computeFinalScore()`:
     *  - each CT cell effective = max(ct, min(ct_remedial, 75))  (KKM 75)
     *  - CT is averaged PER TERM first: each term's CT average is ONE component
     *  - individual / group project: average of available values (one per term)
     *  - final = plain average of available components, no weighting
     *  - returns null when no usable score exists
     *
     * @param array $rows     gradebook_scores rows (both terms)
     * @param array $gbTermMap gradebook_id => term_id
     */
    function gbk_final_score(array $rows, array $gbTermMap = []): ?float
    {
        $ctByTerm = [];
        $indValues = [];
        $grpValues = [];

        foreach ($rows as $row) {
            $termKey = (int) ($gbTermMap[(int) ($row['gradebook_id'] ?? 0)] ?? 0);

            foreach (['ct1', 'ct2', 'ct3'] as $cell) {
                $ct = $row[$cell] ?? null;
                $remedial = $row[$cell . '_remedial'] ?? null;

                $effective = null;

                if ($ct !== null && $ct !== '') {
                    $effective = (float) $ct;
                }

                if ($remedial !== null && $remedial !== '') {
                    $remedialCapped = min((float) $remedial, 75.0);
                    $effective = ($effective === null)
                        ? $remedialCapped
                        : max($effective, $remedialCapped);
                }

                if ($effective !== null) {
                    $ctByTerm[$termKey][] = $effective;
                }
            }

            if (isset($row['individual_project']) && $row['individual_project'] !== '' && $row['individual_project'] !== null) {
                $indValues[] = (float) $row['individual_project'];
            }
            if (isset($row['group_project']) && $row['group_project'] !== '' && $row['group_project'] !== null) {
                $grpValues[] = (float) $row['group_project'];
            }
        }

        // one equally-weighted CT component per term
        ksort($ctByTerm);
        $components = [];
        foreach ($ctByTerm as $ctCells) {
            if ($ctCells) {
                $components[] = array_sum($ctCells) / count($ctCells);
            }
        }

        if ($indValues) {
            $components[] = array_sum($indValues) / count($indValues);
        }
        if ($grpValues) {
            $components[] = array_sum($grpValues) / count($grpValues);
        }

        if (!$components) {
            return null;
        }

        return (float) (array_sum($components) / count($components));
    }
}

if (!function_exists('gbk_letter_grade')) {
    /**
     * Letter grade from a numeric score.
     *
     * Mirrors `_tab_ct_even.php` -> grade(): the score is ROUNDED first
     * (0.5 ke atas dibulatkan ke atas), then A >= 91, B >= 83, C >= 75, else D.
     * Rounding first is required so fractional finals (e.g. 90.5 -> 91) grade
     * correctly; comparing raw floats leaves gaps (90.5 falls through to null).
     */
    function gbk_letter_grade(?float $score): ?string
    {
        if ($score === null) {
            return null;
        }

        $rounded = (float) round($score, 0, PHP_ROUND_HALF_UP);

        if ($rounded >= 91) {
            return 'A';
        }
        if ($rounded >= 83) {
            return 'B';
        }
        if ($rounded >= 75) {
            return 'C';
        }
        return 'D';
    }
}