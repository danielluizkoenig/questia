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

/**
 * External function to create a new question category.
 *
 * @package    tool_questia
 * @copyright  2025 AVA SESI SENAI SC
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class create_category extends external_api {

    /**
     * Parameters definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'name' => new external_value(PARAM_TEXT, 'Category name'),
            'parentid' => new external_value(PARAM_INT, 'Parent category ID (0 for top level)', VALUE_DEFAULT, 0),
            'contextid' => new external_value(PARAM_INT, 'Context ID'),
            'info' => new external_value(PARAM_TEXT, 'Category description', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Create a new question category.
     *
     * @param string $name Category name.
     * @param int $parentid Parent category ID.
     * @param int $contextid Context ID.
     * @param string $info Description.
     * @return array The created category.
     */
    public static function execute(string $name, int $parentid = 0, int $contextid = 0, string $info = ''): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'name' => $name,
            'parentid' => $parentid,
            'contextid' => $contextid,
            'info' => $info,
        ]);

        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('tool/questia:use', $context);

        $name = trim($params['name']);
        if (empty($name)) {
            return [
                'success' => false,
                'categoryid' => 0,
                'message' => 'O nome da categoria não pode ser vazio.',
            ];
        }

        // Determine context for the new category.
        $targetcontextid = $params['contextid'] ?: $context->id;

        // Determine parent.
        $parentid = $params['parentid'];
        if ($parentid === 0) {
            // Find the top category for this context, or use 0.
            $topcategory = $DB->get_record('question_categories', [
                'contextid' => $targetcontextid,
                'parent' => 0,
            ]);
            if ($topcategory) {
                $parentid = $topcategory->id;
            }
        }

        // Check if category with same name already exists under same parent.
        $existing = $DB->get_record('question_categories', [
            'name' => $name,
            'parent' => $parentid,
            'contextid' => $targetcontextid,
        ]);

        if ($existing) {
            return [
                'success' => true,
                'categoryid' => (int) $existing->id,
                'message' => 'Categoria já existe. Usando existente.',
            ];
        }

        // Create the category.
        $category = new \stdClass();
        $category->name = $name;
        $category->contextid = $targetcontextid;
        $category->parent = $parentid;
        $category->info = $params['info'];
        $category->infoformat = FORMAT_HTML;
        $category->sortorder = 999;
        $category->stamp = make_unique_id_code();
        $category->idnumber = null;

        $categoryid = $DB->insert_record('question_categories', $category);

        return [
            'success' => true,
            'categoryid' => (int) $categoryid,
            'message' => 'Categoria criada com sucesso.',
        ];
    }

    /**
     * Return definition.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether creation was successful'),
            'categoryid' => new external_value(PARAM_INT, 'The created category ID'),
            'message' => new external_value(PARAM_TEXT, 'Result message'),
        ]);
    }
}
