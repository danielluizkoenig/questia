<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace tool_questia\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');
require_once($CFG->libdir . '/questionlib.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;
use external_multiple_structure;

/**
 * External function to get available question categories with hierarchy.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_categories extends external_api {

    /**
     * Parameters definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context ID'),
        ]);
    }

    /**
     * Get categories with hierarchy.
     *
     * @param int $contextid Context ID.
     * @return array Categories list with hierarchy.
     */
    public static function execute(int $contextid): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
        ]);

        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('tool/questia:use', $context);

        // Get all contexts we can access (system + coursecat + course).
        $contextids = [$context->id];

        // Add course category contexts.
        $catcontexts = $DB->get_records('context', ['contextlevel' => CONTEXT_COURSECAT], '', 'id');
        foreach ($catcontexts as $ctx) {
            $contextids[] = $ctx->id;
        }

        // Get all question categories from accessible contexts.
        [$insql, $inparams] = $DB->get_in_or_equal($contextids);
        $allcategories = $DB->get_records_select(
            'question_categories',
            "contextid $insql",
            $inparams,
            'contextid, parent, sortorder, name'
        );

        // Build hierarchical tree.
        $result = self::build_category_tree($allcategories);

        return ['categories' => $result];
    }

    /**
     * Build a flat list with indentation representing hierarchy.
     *
     * @param array $categories All category records.
     * @return array Flat list with 'path' showing hierarchy.
     */
    private static function build_category_tree(array $categories): array {
        // Index by id.
        $indexed = [];
        foreach ($categories as $cat) {
            $indexed[$cat->id] = $cat;
        }

        // Build children map.
        $children = [];
        $roots = [];
        foreach ($categories as $cat) {
            if ($cat->parent == 0 || !isset($indexed[$cat->parent])) {
                $roots[] = $cat->id;
            } else {
                $children[$cat->parent][] = $cat->id;
            }
        }

        // Flatten with depth.
        $result = [];
        foreach ($roots as $rootid) {
            self::flatten_tree($rootid, $indexed, $children, 0, $result);
        }

        return $result;
    }

    /**
     * Recursively flatten the tree.
     *
     * @param int $catid Category ID.
     * @param array $indexed All categories indexed by ID.
     * @param array $children Children map.
     * @param int $depth Current depth.
     * @param array $result Result array (passed by reference).
     */
    private static function flatten_tree(int $catid, array $indexed, array $children, int $depth, array &$result): void {
        if (!isset($indexed[$catid])) {
            return;
        }

        $cat = $indexed[$catid];
        $indent = str_repeat('— ', $depth);

        $result[] = [
            'id' => (int) $cat->id,
            'name' => $indent . $cat->name,
            'rawname' => $cat->name,
            'contextid' => (int) $cat->contextid,
            'parent' => (int) $cat->parent,
            'depth' => $depth,
        ];

        // Process children.
        if (isset($children[$catid])) {
            foreach ($children[$catid] as $childid) {
                self::flatten_tree($childid, $indexed, $children, $depth + 1, $result);
            }
        }
    }

    /**
     * Return definition.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'categories' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Category ID'),
                    'name' => new external_value(PARAM_TEXT, 'Category name with hierarchy indent'),
                    'rawname' => new external_value(PARAM_TEXT, 'Category raw name'),
                    'contextid' => new external_value(PARAM_INT, 'Context ID'),
                    'parent' => new external_value(PARAM_INT, 'Parent category ID'),
                    'depth' => new external_value(PARAM_INT, 'Depth level'),
                ])
            ),
        ]);
    }
}
