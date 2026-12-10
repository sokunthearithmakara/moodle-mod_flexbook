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

namespace mod_flexbook\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_flexbook\util;
use mod_interactivevideo\local\external_compat;

external_compat::load();

/**
 * Class actions
 *
 * @package    mod_flexbook
 * @copyright  2026 Sokunthearith Makara <sokunthearithmakara@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class actions extends external_api {
    /**
     * Default parameters
     *
     * @return external_function_parameters
     */
    public static function default_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'id' => new external_value(PARAM_INT, 'The ID of the item to be duplicated', VALUE_REQUIRED),
        ]);
    }

    /**
     * Duplicate parameters
     *
     * @return external_function_parameters
     */
    public static function default_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status of the duplication'),
            'data' => new external_value(PARAM_RAW, 'The data of the duplicated item in JSON format'),
        ]);
    }

    /**
     * Validate edit permission
     *
     * @param int $contextid The context ID.
     * @return void
     */
    public static function validate_edit_context($contextid) {
        if (empty($contextid)) {
            throw new \moodle_exception('invalidcontext', 'error');
        }
        $context = \context::instance_by_id($contextid, IGNORE_MISSING);
        if (!$context) {
            throw new \moodle_exception('invalidcontext', 'error');
        }
        self::validate_context($context);

        // Check if the user has permission to manage this item.
        if (!has_capability('mod/flexbook:edit', $context)) {
            throw new \moodle_exception('nopermission', 'error', '', $context->id);
        }
    }

    /**
     * Validate manage permission
     *
     * @param int $contextid The context ID.
     * @return void
     */
    public static function validate_manage_context($contextid) {
        if (empty($contextid)) {
            throw new \moodle_exception('invalidcontext', 'error');
        }
        $context = \context::instance_by_id($contextid, IGNORE_MISSING);
        if (!$context) {
            throw new \moodle_exception('invalidcontext', 'error');
        }
        self::validate_context($context);

        if (!has_capability('mod/flexbook:manage', $context)) {
            throw new \moodle_exception('nopermission', 'error', '', $context->id);
        }
    }

    /**
     * Validate view permission
     *
     * @param int $contextid The context ID.
     * @return void
     */
    public static function validate_view_context($contextid) {
        $context = \context::instance_by_id($contextid);
        self::validate_context($context);

        // Check if the user has permission to manage this item.
        if (!has_capability('mod/flexbook:view', $context)) {
            throw new \moodle_exception('nopermission', 'error', '', $context->id);
        }
    }

    /**
     * Duplicate parameters
     *
     * @return external_function_parameters
     */
    public static function duplicate_parameters() {
        return self::default_parameters();
    }

    /**
     * Duplicate parameters
     *
     * @return external_function_parameters
     */
    public static function duplicate_returns() {
        return self::default_returns();
    }

    /**
     * Duplicate a flexbook item
     *
     * @param int $contextid The context ID where the item will be duplicated.
     * @param int $id The ID of the item to be duplicated.
     * @return array The result of the duplication.
     * @throws \moodle_exception If the user is not logged in or does not have permission.
     */
    public static function duplicate($contextid, $id) {
        self::validate_parameters(self::duplicate_parameters(), ['contextid' => $contextid, 'id' => $id]);

        self::validate_edit_context($contextid);

        $item = util::copy_item($id, $contextid);

        return ['status' => 'success', 'data' => json_encode($item)];
    }

    /**
     * Delete parameters
     *
     * @return external_function_parameters
     */
    public static function delete_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'id' => new external_value(PARAM_INT, 'The ID of the item to be duplicated', VALUE_REQUIRED),
            'cmid' => new external_value(PARAM_INT, 'The course module ID', VALUE_REQUIRED),
        ]);
    }

    /**
     * Delete a flexbook item
     *
     * @param int $contextid The context ID where the item will be deleted.
     * @param int $id The ID of the item to be deleted.
     * @param int $cmid The course module ID.
     * @return array The result of the deletion.
     */
    public static function delete($contextid, $id, $cmid) {
        self::validate_parameters(self::delete_parameters(), ['contextid' => $contextid, 'id' => $id, 'cmid' => $cmid]);

        self::validate_edit_context($contextid);
        $cm = util::get_context_cm(\context::instance_by_id($contextid));

        util::delete_item($id, $cm->id, $contextid);

        return ['status' => 'success', 'data' => $id];
    }

    /**
     * Delete parameters
     *
     * @return external_function_parameters
     */
    public static function delete_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status of the deletion'),
            'data' => new external_value(PARAM_INT, 'The ID of the deleted item'),
        ]);
    }

    /**
     * Update sequence parameters
     *
     * @return external_function_parameters
     */
    public static function update_sequence_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'instanceid' => new external_value(PARAM_INT, 'The flexbook instance ID', VALUE_REQUIRED),
            'sequence' => new external_value(PARAM_TEXT, 'The sequence of the item', VALUE_REQUIRED),
        ]);
    }

    /**
     * Update sequence of a flexbook item
     *
     * @param int $contextid The context ID where the item will be updated.
     * @param int $instanceid The flexbook instance ID.
     * @param string $sequence The sequence of the item.
     * @return array The result of the update.
     */
    public static function update_sequence($contextid, $instanceid, $sequence) {
        global $DB;
        self::validate_parameters(self::update_sequence_parameters(), [
            'contextid' => $contextid,
            'instanceid' => $instanceid,
            'sequence' => $sequence,
        ]);

        self::validate_edit_context($contextid);
        $cm = util::get_context_cm(\context::instance_by_id($contextid));
        if ((int) $instanceid !== (int) $cm->instance) {
            throw new \moodle_exception('invalidcoursemodule', 'error');
        }

        $instanceid = (int) $cm->instance;

        // Sanitise: keep only non-empty integer-like tokens so we never
        // write arbitrary data to the sequence field.
        $ids = array_filter(
            array_map('intval', explode(',', $sequence)),
            fn($id) => $id > 0
        );

        // Validate that every ID actually belongs to this flexbook instance.
        if (!empty($ids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
            $inparams['cmid'] = $cm->id;
            $records = $DB->get_records_select(
                'flexbook_items',
                "id $insql AND cmid = :cmid",
                $inparams,
                '',
                'id, timestamp'
            );
            if (count($records) !== count($ids)) {
                throw new \moodle_exception('invalidsequence', 'mod_flexbook');
            }

            // Global interactions (timestamp < 0) are always pinned to the top,
            // preserving their submitted relative order; sequential items follow.
            $globalids = [];
            $sequentialids = [];
            foreach ($ids as $id) {
                if (util::is_global_item($records[$id])) {
                    $globalids[] = $id;
                } else {
                    $sequentialids[] = $id;
                }
            }
            $ids = array_merge($globalids, $sequentialids);
        }

        $sequence = implode(',', $ids);

        $DB->set_field('flexbook', 'sequence', $sequence, ['id' => $instanceid]);

        return ['status' => 'success', 'data' => $sequence];
    }

    /**
     * Update sequence return fields
     *
     * @return \external_description
     */
    public static function update_sequence_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status of the update'),
            'data' => new external_value(PARAM_TEXT, 'The sequence of the item'),
        ]);
    }

    /**
     * Quick edit parameters
     *
     * @return external_function_parameters
     */
    public static function quick_edit_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'id' => new external_value(PARAM_INT, 'The ID of the item to be edited'),
            'field' => new external_value(PARAM_TEXT, 'The field to be edited'),
            'value' => new external_value(PARAM_RAW, 'The value of the field'),
            'draftitemid' => new external_value(PARAM_INT, 'The draft item ID', VALUE_DEFAULT, 0),
            'olddraftitemid' => new external_value(PARAM_INT, 'The old draft item ID', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Quick edit parameters
     *
     * @return external_function_parameters
     */
    public static function quick_edit_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status of the update'),
            'data' => new external_value(PARAM_RAW, 'The data of the edited item in JSON format'),
        ]);
    }

    /**
     * Quick edit a flexbook item
     *
     * @param int $contextid The context ID where the item will be updated.
     * @param int $id The ID of the item to be updated.
     * @param string $field The field to be updated.
     * @param string $value The value of the field.
     * @param int $draftitemid The draft item ID.
     * @param int $olddraftitemid The old draft item ID.
     * @return array The result of the quick edit.
     * @throws \moodle_exception If the user is not logged in or does not have permission.
     */
    public static function quick_edit($contextid, $id, $field, $value, $draftitemid = 0, $olddraftitemid = 0) {
        self::validate_parameters(self::quick_edit_parameters(), [
            'contextid' => $contextid,
            'id' => $id,
            'field' => $field,
            'value' => $value,
            'draftitemid' => $draftitemid,
            'olddraftitemid' => $olddraftitemid,
        ]);

        self::validate_edit_context($contextid);

        $item = util::quick_edit($id, $field, $value, $contextid, $draftitemid, $olddraftitemid);

        return ['status' => 'success', 'data' => json_encode($item)];
    }

    /**
     * Save progress parameters
     *
     * @return external_function_parameters
     */
    public static function save_progress_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'id' => new external_value(PARAM_INT, 'The ID of the item to be edited'),
            'markdone' => new external_value(PARAM_BOOL, 'Whether to mark the item as done'),
            'uid' => new external_value(PARAM_INT, 'The user ID'),
            'percentage' => new external_value(PARAM_FLOAT, 'The completion percentage'),
            'g' => new external_value(PARAM_FLOAT, 'The grade'),
            'gradeiteminstance' => new external_value(PARAM_INT, 'The grade item instance ID'),
            'c' => new external_value(PARAM_INT, 'The completion status'),
            'xp' => new external_value(PARAM_FLOAT, 'The experience'),
            'completeditems' => new external_value(PARAM_RAW, 'The completed items'),
            'completiondetails' => new external_value(PARAM_RAW, 'The completion details'),
            'details' => new external_value(PARAM_RAW, 'The details'),
            'annotationtype' => new external_value(PARAM_TEXT, 'The annotation type'),
            'cmid' => new external_value(PARAM_INT, 'The course module ID'),
            'completionid' => new external_value(PARAM_INT, 'The completion ID'),
            'updatestate' => new external_value(PARAM_INT, 'The updatestate'),
            'courseid' => new external_value(PARAM_INT, 'The course ID'),
        ]);
    }

    /**
     * Save progress of a flexbook item
     *
     * @param int $contextid The context ID where the item will be updated.
     * @param int $id The ID of the item to be updated.
     * @param bool $markdone Whether to mark the item as done.
     * @param int $uid The user ID.
     * @param float $percentage The completion percentage.
     * @param float $g The grade.
     * @param int $gradeiteminstance The grade item instance ID.
     * @param int $c The completion status.
     * @param int $xp The experience.
     * @param string $completeditems The completed items.
     * @param string $completiondetails The completion details.
     * @param string $details The details.
     * @param string $annotationtype The annotation type.
     * @param int $cmid The course module ID.
     * @param int $completionid The completion ID.
     * @param int $updatestate The updatestate.
     * @param int $courseid The course ID.
     * @return array The result of the save progress.
     * @throws \moodle_exception If the user is not logged in or does not have permission.
     */
    public static function save_progress(
        $contextid,
        $id,
        $markdone,
        $uid,
        $percentage,
        $g,
        $gradeiteminstance,
        $c,
        $xp,
        $completeditems,
        $completiondetails,
        $details,
        $annotationtype,
        $cmid,
        $completionid,
        $updatestate,
        $courseid
    ) {
        self::validate_parameters(self::save_progress_parameters(), [
            'contextid' => $contextid,
            'id' => $id,
            'markdone' => $markdone,
            'uid' => $uid,
            'percentage' => $percentage,
            'g' => $g,
            'gradeiteminstance' => $gradeiteminstance,
            'c' => $c,
            'xp' => $xp,
            'completeditems' => $completeditems,
            'completiondetails' => $completiondetails,
            'details' => $details,
            'annotationtype' => $annotationtype,
            'cmid' => $cmid,
            'completionid' => $completionid,
            'updatestate' => $updatestate,
            'courseid' => $courseid,
        ]);

        self::validate_view_context($contextid);
        $context = \context::instance_by_id($contextid);
        $cm = util::get_context_cm($context);
        $uid = util::resolve_target_userid($context, $uid);
        $cmid = $cm->id;
        $courseid = $cm->course;
        if ($gradeiteminstance > 0) {
            $gradeiteminstance = $cm->instance;
        }

        $progress = util::save_progress(
            $cmid,
            $uid,
            $completeditems,
            $completiondetails,
            $markdone,
            $annotationtype,
            $details,
            $c,
            $percentage,
            $g,
            $gradeiteminstance,
            $xp,
            $updatestate,
            $courseid
        );

        return ['status' => 'success', 'data' => json_encode($progress)];
    }

    /**
     * Return the description of the return value of save_progress function
     *
     * @return \external_description
     */
    public static function save_progress_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status of the save progress'),
            'data' => new external_value(PARAM_RAW, 'The data of the saved progress in JSON format'),
        ]);
    }

    /**
     * Save interaction data parameters
     *
     * @return external_function_parameters
     */
    public static function save_interaction_data_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'completionid' => new external_value(PARAM_INT, 'The completion record ID', VALUE_REQUIRED),
            'details' => new external_value(PARAM_RAW, 'JSON encoded interaction data (timespent + views)', VALUE_REQUIRED),
            'lastviewed' => new external_value(PARAM_RAW, 'Last viewed annotation ID', VALUE_DEFAULT, 0),
            'reachend' => new external_value(PARAM_BOOL, 'Whether the user reached the end', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Save lightweight interaction data (timespent, views, lastviewed) without touching completion state.
     *
     * @param int $contextid The context ID.
     * @param int $completionid The flexbook_completion record ID.
     * @param string $details JSON encoded object with timespent and views maps.
     * @param string|int $lastviewed Last annotation ID the user viewed.
     * @param bool $reachend Whether the user reached the end.
     * @return array
     */
    public static function save_interaction_data($contextid, $completionid, $details, $lastviewed = 0, $reachend = false) {
        global $DB, $CFG;
        self::validate_parameters(self::save_interaction_data_parameters(), [
            'contextid' => $contextid,
            'completionid' => $completionid,
            'details' => $details,
            'lastviewed' => $lastviewed,
            'reachend' => $reachend,
        ]);

        self::validate_view_context($contextid);

        $overallcomplete = null;
        if ($completionid > 0) {
            $context = \context::instance_by_id($contextid);
            // Own progress of this activity only.
            $record = util::require_completion_in_context($completionid, $context);
            util::resolve_target_userid($context, $record->userid);
            if ($record) {
                $DB->set_field('flexbook_completion', 'details', $details, ['id' => $completionid]);
                if ($lastviewed === 'endscreen') {
                    $lastviewed = 0;
                }
                $DB->set_field('flexbook_completion', 'lastviewed', $lastviewed, ['id' => $completionid]);
                if ($reachend) {
                    $timeended = $DB->get_field('flexbook_completion', 'timeended', ['id' => $completionid]);
                    if (!$timeended) {
                        $DB->set_field('flexbook_completion', 'timeended', time(), ['id' => $completionid]);

                        // Trigger completion state update.
                        $modinfo = get_fast_modinfo($record->courseid);
                        $cm = $modinfo->get_cm($record->cmid);
                        if ($cm->completion > 1) {
                            require_once($CFG->dirroot . '/lib/completionlib.php');
                            $course = new \stdClass();
                            $course->id = $record->courseid;
                            $completion = new \completion_info($course);
                            $completion->update_state($cm);
                            $overallcomplete = $completion->internal_get_state($cm, $record->userid, null);
                        }
                    }
                }
            }
        }

        return ['status' => 'success', 'data' => json_encode([
            'details' => $details,
            'lastviewed' => $lastviewed,
            'reachend' => $reachend,
            'overallcomplete' => ($overallcomplete == COMPLETION_COMPLETE || $overallcomplete == COMPLETION_COMPLETE_PASS),
        ])];
    }

    /**
     * Return the description of the return value of save_interaction_data function.
     *
     * @return \external_description
     */
    public static function save_interaction_data_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status'),
            'data' => new external_value(PARAM_RAW, 'The saved data as JSON'),
        ]);
    }

    /**
     * Get report data parameters
     *
     * @return external_function_parameters
     */
    public static function get_report_data_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'cmid' => new external_value(PARAM_INT, 'The course module ID', VALUE_REQUIRED),
            'groupid' => new external_value(PARAM_INT, 'The group ID', VALUE_DEFAULT, 0),
            'courseid' => new external_value(PARAM_INT, 'The course ID', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Get report data
     *
     * @param int $contextid The context ID.
     * @param int $cmid The flexbook instance ID.
     * @param int $groupid The group ID.
     * @param int $courseid The course ID.
     * @return array
     */
    public static function get_report_data($contextid, $cmid, $groupid = 0, $courseid = 0) {
        global $DB;
        self::validate_parameters(self::get_report_data_parameters(), [
            'contextid' => $contextid,
            'cmid' => $cmid,
            'groupid' => $groupid,
            'courseid' => $courseid,
        ]);

        $context = \context::instance_by_id($contextid);
        self::validate_context($context);
        if (!has_capability('mod/flexbook:viewreport', $context)) {
            throw new \moodle_exception('nopermission', 'error', '', $context->id);
        }
        $cm = util::get_context_cm($context);
        if ((int) $cmid !== (int) $cm->id) {
            throw new \moodle_exception('invalidcoursemodule', 'error');
        }
        if ($groupid && !$DB->record_exists('groups', ['id' => $groupid, 'courseid' => $cm->course])) {
            throw new \moodle_exception('invalidgroupid', 'error');
        }

        $records = util::get_report_data_by_group($cm->id, $groupid, $contextid, $cm->course);

        return ['status' => 'success', 'data' => json_encode(array_values($records))];
    }

    /**
     * Get report data returns
     *
     * @return \external_description
     */
    public static function get_report_data_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status'),
            'data' => new external_value(PARAM_RAW, 'The report data as JSON'),
        ]);
    }

    /**
     * Delete progress parameters
     *
     * @return external_function_parameters
     */
    public static function delete_progress_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'cmid' => new external_value(PARAM_INT, 'The course module ID', VALUE_REQUIRED),
            'recordids' => new external_value(PARAM_TEXT, 'Comma separated completion record IDs', VALUE_REQUIRED),
            'courseid' => new external_value(PARAM_INT, 'The course ID', VALUE_REQUIRED),
        ]);
    }

    /**
     * Delete progress
     *
     * @param int $contextid The context ID.
     * @param int $cmid The course module ID.
     * @param string $recordids Comma separated completion record IDs.
     * @param int $courseid The course ID.
     * @return array
     */
    public static function delete_progress($contextid, $cmid, $recordids, $courseid) {
        global $USER, $DB;
        self::validate_parameters(self::delete_progress_parameters(), [
            'contextid' => $contextid,
            'cmid' => $cmid,
            'recordids' => $recordids,
            'courseid' => $courseid,
        ]);

        $context = \context::instance_by_id($contextid);
        self::validate_context($context);
        $caneditreport = has_capability('mod/flexbook:editreport', $context);

        $cm = util::get_context_cm($context);
        if ((int) $cmid !== (int) $cm->id) {
            throw new \moodle_exception('invalidcoursemodule', 'error');
        }
        $courseid = $cm->course;
        $moduleinstance = $DB->get_record('flexbook', ['id' => $cm->instance], '*', MUST_EXIST);
        $displayoptions = json_decode($moduleinstance->displayoptions, true);
        $allowdeleteprogress = !empty($displayoptions['allowdeleteprogress']);

        $ids = array_values(array_filter(array_map('intval', explode(',', $recordids))));
        if (!$ids) {
            throw new \moodle_exception('invalidrecord', 'error');
        }
        foreach ($ids as $id) {
            $completion = util::require_completion_in_context($id, $context);
            if (!$caneditreport) {
                if (!$allowdeleteprogress || $completion->userid != $USER->id) {
                    throw new \moodle_exception('nopermission', 'error', '', $context->id);
                }
            }
        }

        if (count($ids) == 1) {
            util::delete_progress_by_id($contextid, $ids[0], $courseid, $cmid);
        } else {
            util::delete_progress_by_ids($contextid, $ids, $courseid, $cmid);
        }

        return ['status' => 'success', 'data' => 'deleted'];
    }

    /**
     * Delete progress returns
     *
     * @return \external_description
     */
    public static function delete_progress_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status'),
            'data' => new external_value(PARAM_TEXT, 'The data'),
        ]);
    }

    /**
     * Delete completion data parameters
     *
     * @return external_function_parameters
     */
    public static function delete_completion_data_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'id' => new external_value(PARAM_INT, 'The ID of the completion record', VALUE_REQUIRED),
            'itemid' => new external_value(PARAM_INT, 'The ID of the interaction', VALUE_REQUIRED),
            'userid' => new external_value(PARAM_INT, 'The ID of the user', VALUE_REQUIRED),
        ]);
    }

    /**
     * Delete own completion data parameters
     *
     * @return external_function_parameters
     */
    public static function delete_own_completion_data_parameters() {
        return self::delete_completion_data_parameters();
    }

    /**
     * Delete own completion data
     *
     * @param int $contextid The context ID.
     * @param int $id The ID of the completion record.
     * @param int $itemid The ID of the interaction.
     * @param int $userid The ID of the user.
     * @return array The result of the deletion.
     */
    public static function delete_own_completion_data($contextid, $id, $itemid, $userid) {
        global $USER, $DB;
        self::validate_parameters(self::delete_own_completion_data_parameters(), [
            'contextid' => $contextid,
            'id' => $id,
            'itemid' => $itemid,
            'userid' => $userid,
        ]);

        if ($userid != $USER->id) {
            throw new \moodle_exception('nopermission', 'error');
        }

        self::validate_view_context($contextid);
        $context = \context::instance_by_id($contextid);
        util::require_completion_in_context($id, $context, $USER->id);
        // An interaction deleted since keeps its progress; one that exists must be this activity's.
        if ($DB->record_exists('flexbook_items', ['id' => $itemid])) {
            util::require_item_in_context($itemid, $context);
        }

        $result = util::delete_completion_data($id, $itemid, $USER->id, $contextid);
        $resdecode = json_decode($result);
        if (isset($resdecode->error)) {
            return ['status' => 'error', 'data' => $result];
        }

        return ['status' => 'success', 'data' => $result];
    }

    /**
     * Delete own completion data returns
     *
     * @return external_single_structure
     */
    public static function delete_own_completion_data_returns() {
        return self::delete_completion_data_returns();
    }

    /**
     * Delete completion data
     *
     * @param int $contextid The context ID.
     * @param int $id The completion ID.
     * @param int $itemid The item ID.
     * @param int $userid The user ID.
     * @return array
     */
    public static function delete_completion_data($contextid, $id, $itemid, $userid) {
        global $DB;
        self::validate_parameters(self::delete_completion_data_parameters(), [
            'contextid' => $contextid,
            'id' => $id,
            'itemid' => $itemid,
            'userid' => $userid,
        ]);

        $context = \context::instance_by_id($contextid);
        self::validate_context($context);
        if (!has_capability('mod/flexbook:editreport', $context)) {
            throw new \moodle_exception('nopermission', 'error', '', $context->id);
        }
        $completion = util::require_completion_in_context($id, $context);
        // An interaction deleted since keeps its progress; one that exists must be this activity's.
        if ($DB->record_exists('flexbook_items', ['id' => $itemid])) {
            util::require_item_in_context($itemid, $context);
        }

        $result = util::delete_completion_data($id, $itemid, $completion->userid, $contextid);
        $resdecode = json_decode($result);
        if (isset($resdecode->error)) {
            return ['status' => 'error', 'data' => $result];
        }

        return ['status' => 'success', 'data' => $result];
    }

    /**
     * Delete completion data returns
     *
     * @return \external_description
     */
    public static function delete_completion_data_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status'),
            'data' => new external_value(PARAM_RAW, 'The data as JSON string'),
        ]);
    }

    /**
     * Override completion XP parameters
     *
     * @return external_function_parameters
     */
    public static function override_completion_xp_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'id' => new external_value(PARAM_INT, 'The ID of the completion record', VALUE_REQUIRED),
            'itemid' => new external_value(PARAM_INT, 'The ID of the interaction', VALUE_REQUIRED),
            'userid' => new external_value(PARAM_INT, 'The ID of the user', VALUE_REQUIRED),
            'xp' => new external_value(PARAM_FLOAT, 'The overridden earned XP', VALUE_REQUIRED),
            'courseid' => new external_value(PARAM_INT, 'The course ID', VALUE_DEFAULT, 0),
            'reportview' => new external_value(PARAM_RAW, 'Client-built reportView string', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Override the earned XP of a completed interaction.
     *
     * @param int $contextid The context ID.
     * @param int $id The completion ID.
     * @param int $itemid The item ID.
     * @param int $userid The user ID.
     * @param float $xp The overridden earned XP.
     * @param int $courseid The course ID.
     * @param string $reportview Client-built reportView string.
     * @return array
     */
    public static function override_completion_xp($contextid, $id, $itemid, $userid, $xp, $courseid = 0, $reportview = '') {
        self::validate_parameters(self::override_completion_xp_parameters(), [
            'contextid' => $contextid,
            'id' => $id,
            'itemid' => $itemid,
            'userid' => $userid,
            'xp' => $xp,
            'courseid' => $courseid,
            'reportview' => $reportview,
        ]);

        $context = \context::instance_by_id($contextid);
        self::validate_context($context);
        if (!has_capability('mod/flexbook:editreport', $context)) {
            throw new \moodle_exception('nopermission', 'error', '', $context->id);
        }

        $result = util::override_completion_xp($id, $itemid, $userid, $contextid, $xp, $courseid, $reportview);
        $resdecode = json_decode($result);
        if (isset($resdecode->error)) {
            return ['status' => 'error', 'data' => $result];
        }

        return ['status' => 'success', 'data' => $result];
    }

    /**
     * Override completion XP returns
     *
     * @return \external_description
     */
    public static function override_completion_xp_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status'),
            'data' => new external_value(PARAM_RAW, 'The data as JSON string'),
        ]);
    }

    /**
     * Get logs parameters
     *
     * @return external_function_parameters
     */
    public static function get_logs_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'userids' => new external_value(PARAM_TEXT, 'Comma separated user IDs', VALUE_REQUIRED),
            'annotationid' => new external_value(PARAM_INT, 'The annotation ID', VALUE_REQUIRED),
            'type' => new external_value(PARAM_TEXT, 'The type of the log', VALUE_DEFAULT, ''),
            'cmid' => new external_value(PARAM_INT, 'The course module ID', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Get logs
     *
     * @param int $contextid The context ID.
     * @param string $userids Comma separated user IDs.
     * @param int $annotationid The annotation ID.
     * @param string $type The type of the log.
     * @param int $cmid The course module ID.
     * @return array
     */
    public static function get_logs($contextid, $userids, $annotationid, $type = '', $cmid = 0) {
        self::validate_parameters(self::get_logs_parameters(), [
            'contextid' => $contextid,
            'userids' => $userids,
            'annotationid' => $annotationid,
            'type' => $type,
            'cmid' => $cmid,
        ]);

        global $USER, $DB;
        self::validate_view_context($contextid);
        $context = \context::instance_by_id($contextid);
        $cm = util::get_context_cm($context);

        $userids = array_values(array_filter(array_map('intval', explode(',', $userids))));
        if ($userids !== [(int) $USER->id]) {
            require_capability('mod/flexbook:viewreport', $context);
        }
        if ($annotationid) {
            util::require_item_in_context($annotationid, $context);
            $logs = util::get_logs_by_userids($userids, $annotationid, $contextid, $type, $cm->id);
        } else {
            // Without an interaction, only logs of this activity's interactions.
            $itemids = $DB->get_fieldset_select('flexbook_items', 'id', 'cmid = ?', [$cm->id]);
            $logs = array_values(array_filter(
                util::get_logs_by_userids($userids, 0, $contextid, $type, $cm->id),
                fn($log) => in_array($log->annotationid, $itemids)
            ));
        }

        return ['status' => 'success', 'data' => json_encode($logs)];
    }

    /**
     * Get logs returns
     *
     * @return \external_description
     */
    public static function get_logs_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status'),
            'data' => new external_value(PARAM_RAW, 'The logs as JSON string'),
        ]);
    }

    /**
     * Save log parameters
     *
     * @return external_function_parameters
     */
    public static function save_log_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'userid' => new external_value(PARAM_INT, 'The user ID', VALUE_REQUIRED),
            'annotationid' => new external_value(PARAM_INT, 'The annotation ID', VALUE_REQUIRED),
            'cmid' => new external_value(PARAM_INT, 'The course module ID', VALUE_REQUIRED),
            'data' => new external_value(PARAM_RAW, 'The data of the log in JSON format', VALUE_REQUIRED),
            'replaceexisting' => new external_value(PARAM_INT, 'Whether to replace existing log', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Save log
     *
     * @param int $contextid The context ID.
     * @param int $userid The user ID.
     * @param int $annotationid The annotation ID.
     * @param int $cmid The course module ID.
     * @param string $data The data of the log in JSON format.
     * @param int $replaceexisting Whether to replace existing log.
     * @return array
     */
    public static function save_log($contextid, $userid, $annotationid, $cmid, $data, $replaceexisting = 0) {
        self::validate_parameters(self::save_log_parameters(), [
            'contextid' => $contextid,
            'userid' => $userid,
            'annotationid' => $annotationid,
            'cmid' => $cmid,
            'data' => $data,
            'replaceexisting' => $replaceexisting,
        ]);

        self::validate_view_context($contextid);
        $context = \context::instance_by_id($contextid);
        $cm = util::get_context_cm($context);
        $userid = util::resolve_target_userid($context, $userid);
        util::require_item_in_context($annotationid, $context);
        if (!is_object(json_decode($data))) {
            throw new \invalid_parameter_exception('Log data must be a JSON object');
        }

        $log = util::save_log($userid, $annotationid, $cm->id, $data, $contextid, $replaceexisting);

        return ['status' => 'success', 'data' => json_encode($log)];
    }

    /**
     * Save log returns
     *
     * @return \external_description
     */
    public static function save_log_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_TEXT, 'The status'),
            'data' => new external_value(PARAM_RAW, 'The saved log as JSON string'),
        ]);
    }
    /**
     * Upload recording parameters
     *
     * @return external_function_parameters
     */
    public static function upload_recording_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'cmid' => new external_value(PARAM_INT, 'The course module ID', VALUE_REQUIRED),
            'annotationid' => new external_value(PARAM_INT, 'The interaction ID', VALUE_REQUIRED),
            'extension' => new external_value(PARAM_ALPHANUM, 'File extension, such as webm or m4a', VALUE_REQUIRED),
            'data' => new external_value(PARAM_RAW, 'The recording, base64 encoded', VALUE_REQUIRED),
        ]);
    }

    /**
     * Store a recording from H5P content, such as a spoken answer a teacher grades, as a
     * file of the current user's log for the interaction.
     *
     * @param int $contextid The context ID.
     * @param int $cmid The course module ID.
     * @param int $annotationid The interaction ID.
     * @param string $extension File extension.
     * @param string $data The recording, base64 encoded.
     * @return array
     */
    public static function upload_recording($contextid, $cmid, $annotationid, $extension, $data) {
        global $DB, $USER;
        $params = self::validate_parameters(self::upload_recording_parameters(), [
            'contextid' => $contextid,
            'cmid' => $cmid,
            'annotationid' => $annotationid,
            'extension' => $extension,
            'data' => $data,
        ]);

        self::validate_view_context($params['contextid']);
        $context = \context::instance_by_id($params['contextid']);
        if ($context->contextlevel != CONTEXT_MODULE || (int) $context->instanceid !== (int) $params['cmid']) {
            throw new \moodle_exception('invalidcoursemodule', 'error');
        }
        if (!$DB->record_exists('flexbook_items', ['id' => $params['annotationid'], 'cmid' => $params['cmid']])) {
            throw new \moodle_exception('invalidrecord', 'error');
        }

        $logid = \mod_interactivevideo\local\recording_store::get_log_id(
            'flexbook',
            $USER->id,
            $params['annotationid'],
            $params['cmid']
        );
        $url = \mod_interactivevideo\local\recording_store::save(
            $context,
            'mod_flexbook',
            $logid,
            $params['extension'],
            $params['data']
        );
        return ['url' => $url];
    }

    /**
     * Upload recording returns
     *
     * @return \external_description
     */
    public static function upload_recording_returns() {
        return new external_single_structure([
            'url' => new external_value(PARAM_URL, 'The address of the stored recording'),
        ]);
    }

    /**
     * Create interaction parameters
     *
     * @return external_function_parameters
     */
    public static function create_interaction_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'courseid' => new external_value(PARAM_INT, 'The course ID', VALUE_REQUIRED),
            'cmid' => new external_value(PARAM_INT, 'The course module ID', VALUE_REQUIRED),
            'annotationid' => new external_value(PARAM_INT, 'The Flexbook instance ID', VALUE_REQUIRED),
            'type' => new external_value(PARAM_TEXT, 'The interaction type', VALUE_REQUIRED),
            'title' => new external_value(PARAM_TEXT, 'The interaction title', VALUE_REQUIRED),
            'content' => new external_value(PARAM_RAW, 'The interaction content', VALUE_DEFAULT, ''),
            'draftitemid' => new external_value(PARAM_INT, 'The draft item ID', VALUE_DEFAULT, 0),
            'anchorid' => new external_value(PARAM_INT, 'The anchor interaction ID', VALUE_DEFAULT, 0),
            'url' => new external_value(PARAM_URL, 'The URL of the file', VALUE_DEFAULT, ''),
            'char1' => new external_value(PARAM_TEXT, 'Extra property 1', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Create interaction
     *
     * @param int $contextid The context ID.
     * @param int $courseid The course ID.
     * @param int $cmid The course module ID.
     * @param int $annotationid The Flexbook instance ID.
     * @param string $type The interaction type.
     * @param string $title The interaction title.
     * @param string $content The interaction content.
     * @param int $draftitemid The draft item ID.
     * @param int $anchorid The anchor interaction ID.
     * @param string $url The URL of the file.
     * @param string $char1 Extra property 1.
     * @return array The result of the creation.
     */
    public static function create_interaction(
        $contextid,
        $courseid,
        $cmid,
        $annotationid,
        $type,
        $title,
        $content = '',
        $draftitemid = 0,
        $anchorid = 0,
        $url = '',
        $char1 = ''
    ) {
        self::validate_parameters(self::create_interaction_parameters(), [
            'contextid' => $contextid,
            'courseid' => $courseid,
            'cmid' => $cmid,
            'annotationid' => $annotationid,
            'type' => $type,
            'title' => $title,
            'content' => $content,
            'draftitemid' => $draftitemid,
            'anchorid' => $anchorid,
            'url' => $url,
            'char1' => $char1,
        ]);

        self::validate_edit_context($contextid);
        $cm = util::get_context_cm(\context::instance_by_id($contextid));
        $courseid = $cm->course;
        $cmid = $cm->id;
        $annotationid = $cm->instance;

        // Global (singleton) types use -1 so they pin to the top and stay out of
        // the learner navigation sequence; regular pages use 0.
        $allowmultiple = true;
        $types = util::get_all_activitytypes();
        foreach ($types as $typeinfo) {
            if (($typeinfo['name'] ?? '') === $type) {
                $allowmultiple = !empty($typeinfo['allowmultiple']);
                break;
            }
        }

        $data = [
            'contextid' => $contextid,
            'courseid' => $courseid,
            'cmid' => $cmid,
            'annotationid' => $annotationid,
            'type' => $type,
            'title' => $title,
            'content' => $content,
            'draftitemid' => $draftitemid,
            'anchorid' => $anchorid,
            'timestamp' => $allowmultiple ? 0 : -1,
            'hascompletion' => 0,
            'xp' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
            'url' => $url,
            'char1' => $char1,
        ];

        $item = util::create_instance($type, $data);

        return [
            'status' => 'success',
            'data' => json_encode($item),
        ];
    }

    /**
     * Create interaction return fields
     *
     * @return \external_description
     */
    public static function create_interaction_returns() {
        return self::default_returns();
    }

    /**
     * Import items parameters
     *
     * @return external_function_parameters
     */
    public static function import_items_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The destination context ID', VALUE_REQUIRED),
            'fromcourse' => new external_value(PARAM_INT, 'The source course ID', VALUE_REQUIRED),
            'tocourse' => new external_value(PARAM_INT, 'The destination course ID', VALUE_REQUIRED),
            'fromcm' => new external_value(PARAM_INT, 'The source course module ID', VALUE_DEFAULT, 0),
            'tocm' => new external_value(PARAM_INT, 'The destination flexbook instance ID', VALUE_REQUIRED),
            'module' => new external_value(PARAM_INT, 'The destination course module ID', VALUE_REQUIRED),
            'items' => new external_value(PARAM_RAW, 'JSON encoded array of item records', VALUE_REQUIRED),
            'afterid' => new external_value(PARAM_INT, 'Insert after this item ID, or 0 to append', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Import items into a flexbook instance (clipboard paste / cross-activity).
     *
     * @param int $contextid The destination context ID.
     * @param int $fromcourse The source course ID.
     * @param int $tocourse The destination course ID.
     * @param int $fromcm The source course module ID.
     * @param int $tocm The destination flexbook instance ID.
     * @param int $module The destination course module ID.
     * @param string $items JSON encoded array of item records.
     * @param int $afterid Insert after this item ID, or 0 to append.
     * @return array The result of the import.
     */
    public static function import_items($contextid, $fromcourse, $tocourse, $fromcm, $tocm, $module, $items, $afterid = 0) {
        self::validate_parameters(self::import_items_parameters(), [
            'contextid' => $contextid,
            'fromcourse' => $fromcourse,
            'tocourse' => $tocourse,
            'fromcm' => $fromcm,
            'tocm' => $tocm,
            'module' => $module,
            'items' => $items,
            'afterid' => $afterid,
        ]);

        self::validate_edit_context($contextid);

        $decoded = json_decode($items, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        $copied = util::import_items($fromcourse, $tocourse, $module, $fromcm, $tocm, $decoded, $contextid, $afterid);

        return ['status' => 'success', 'data' => json_encode($copied)];
    }

    /**
     * Import items return fields
     *
     * @return \external_description
     */
    public static function import_items_returns() {
        return self::default_returns();
    }

    /**
     * Import pack parameters
     *
     * @return external_function_parameters
     */
    public static function import_pack_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The destination context ID', VALUE_REQUIRED),
            'instanceid' => new external_value(PARAM_INT, 'The destination flexbook instance ID', VALUE_REQUIRED),
            'module' => new external_value(PARAM_INT, 'The destination course module ID', VALUE_REQUIRED),
            'courseid' => new external_value(PARAM_INT, 'The destination course ID', VALUE_REQUIRED),
            'draftitemid' => new external_value(PARAM_INT, 'The user draft item ID holding the .fbz file', VALUE_REQUIRED),
            'afterid' => new external_value(PARAM_INT, 'Insert after this item ID, or 0 to append', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Import items from an uploaded .fbz pack.
     *
     * @param int $contextid The destination context ID.
     * @param int $instanceid The destination flexbook instance ID.
     * @param int $module The destination course module ID.
     * @param int $courseid The destination course ID.
     * @param int $draftitemid The user draft item ID holding the .fbz file.
     * @param int $afterid Insert after this item ID, or 0 to append.
     * @return array The result of the import.
     */
    public static function import_pack($contextid, $instanceid, $module, $courseid, $draftitemid, $afterid = 0) {
        self::validate_parameters(self::import_pack_parameters(), [
            'contextid' => $contextid,
            'instanceid' => $instanceid,
            'module' => $module,
            'courseid' => $courseid,
            'draftitemid' => $draftitemid,
            'afterid' => $afterid,
        ]);

        self::validate_edit_context($contextid);
        $cm = util::get_context_cm(\context::instance_by_id($contextid));

        $result = util::import_pack_from_draft($contextid, $cm->instance, $cm->id, $cm->course, $draftitemid, $afterid);

        return ['status' => 'success', 'data' => json_encode($result)];
    }

    /**
     * Import pack return fields
     *
     * @return \external_description
     */
    public static function import_pack_returns() {
        return self::default_returns();
    }

    /**
     * Download items parameters
     *
     * @return external_function_parameters
     */
    public static function download_items_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'cmid' => new external_value(PARAM_INT, 'The course module ID', VALUE_REQUIRED),
            'courseid' => new external_value(PARAM_INT, 'The course ID', VALUE_REQUIRED),
            'items' => new external_value(PARAM_RAW, 'JSON encoded array of item records', VALUE_REQUIRED),
        ]);
    }

    /**
     * Package selected items into a downloadable .fbz file.
     *
     * @param int $contextid The context ID.
     * @param int $cmid The course module ID.
     * @param int $courseid The course ID.
     * @param string $items JSON encoded array of item records.
     * @return array The result containing the download URL.
     */
    public static function download_items($contextid, $cmid, $courseid, $items) {
        self::validate_parameters(self::download_items_parameters(), [
            'contextid' => $contextid,
            'cmid' => $cmid,
            'courseid' => $courseid,
            'items' => $items,
        ]);

        self::validate_edit_context($contextid);

        $url = util::download_items($items, $cmid, $courseid, $contextid);

        return ['status' => 'success', 'data' => $url];
    }

    /**
     * Download items return fields
     *
     * @return \external_description
     */
    public static function download_items_returns() {
        return self::default_returns();
    }
    /**
     * Upload file parameters
     *
     * @return external_function_parameters
     */
    public static function upload_file_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'filename' => new external_value(PARAM_FILE, 'The file name', VALUE_REQUIRED),
            'filecontent' => new external_value(PARAM_RAW, 'The file content (base64)', VALUE_REQUIRED),
            'itemid' => new external_value(PARAM_INT, 'The draft item ID', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Upload file to draft area
     *
     * @param int $contextid The context ID.
     * @param string $filename The file name.
     * @param string $filecontent The file content.
     * @param int $itemid The draft item ID.
     * @return array The result of the upload.
     */
    public static function upload_file($contextid, $filename, $filecontent, $itemid = 0) {
        self::validate_parameters(self::upload_file_parameters(), [
            'contextid' => $contextid,
            'filename' => $filename,
            'filecontent' => $filecontent,
            'itemid' => $itemid,
        ]);

        self::validate_edit_context($contextid);
        global $CFG, $DB, $USER;

        $context = \context::instance_by_id($contextid);
        if ($context->contextlevel !== CONTEXT_MODULE) {
            throw new \moodle_exception('invalidcontext', 'error');
        }
        $cm = get_coursemodule_from_id('flexbook', $context->instanceid, 0, false, MUST_EXIST);
        $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
        $usercontext = \context_user::instance($USER->id);

        require_once($CFG->libdir . '/filelib.php');
        $fs = \get_file_storage();

        $decodedcontent = base64_decode($filecontent, true);
        if ($decodedcontent === false || $decodedcontent === '') {
            throw new \moodle_exception('invaliduploadcontent', 'mod_flexbook');
        }

        $filesize = strlen($decodedcontent);
        $maxbytes = get_max_upload_file_size($CFG->maxbytes, $course->maxbytes);
        if ($maxbytes > 0 && $filesize > $maxbytes) {
            throw new \moodle_exception('uploadfiletoolarge', 'mod_flexbook', '', display_size($maxbytes));
        }

        $itemid = $itemid > 0 ? $itemid : \file_get_unused_draft_itemid();

        // Handle duplicate filenames in the same draft area.
        $originalfilename = $filename;
        $counter = 1;
        while ($fs->file_exists($usercontext->id, 'user', 'draft', $itemid, '/', $filename)) {
            $pathinfo = pathinfo($originalfilename);
            $ext = isset($pathinfo['extension']) ? '.' . $pathinfo['extension'] : '';
            $filename = $pathinfo['filename'] . '_' . $counter . $ext;
            $counter++;
        }

        $filerecord = [
            'contextid' => $usercontext->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => $filename,
        ];

        $fs->create_file_from_string($filerecord, $decodedcontent);
        $url = \moodle_url::make_draftfile_url($filerecord['itemid'], $filerecord['filepath'], $filerecord['filename']);

        return [
            'status' => 'success',
            'data' => json_encode([
                'itemid' => $filerecord['itemid'],
                'url' => $url->out(false),
            ]),
        ];
    }

    /**
     * Upload file return fields
     *
     * @return \external_description
     */
    public static function upload_file_returns() {
        return self::default_returns();
    }

    /**
     * Save defaults parameters
     *
     * @return external_function_parameters
     */
    public static function save_defaults_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'courseid' => new external_value(PARAM_INT, 'The course ID', VALUE_REQUIRED),
            'defaults' => new external_value(PARAM_RAW, 'JSON encoded array of default records', VALUE_REQUIRED),
        ]);
    }

    /**
     * Save interaction-type course defaults.
     *
     * @param int $contextid The context ID.
     * @param int $courseid The course ID.
     * @param string $defaults JSON encoded array of default records.
     * @return array The result of the save.
     */
    public static function save_defaults($contextid, $courseid, $defaults) {
        self::validate_parameters(self::save_defaults_parameters(), [
            'contextid' => $contextid,
            'courseid' => $courseid,
            'defaults' => $defaults,
        ]);

        self::validate_edit_context($contextid);

        $records = json_decode($defaults, true);
        if (!is_array($records)) {
            throw new \moodle_exception('invaliddefaults', 'mod_flexbook');
        }
        $courseid = \context::instance_by_id($contextid)->get_course_context()->instanceid;
        foreach ($records as &$record) {
            $record = (array) $record;
            $record['courseid'] = $courseid;
        }
        unset($record);

        $saved = util::save_defaults($records);

        return ['status' => 'success', 'data' => json_encode($saved)];
    }

    /**
     * Save defaults return fields
     *
     * @return \external_description
     */
    public static function save_defaults_returns() {
        return self::default_returns();
    }

    /**
     * Delete default parameters
     *
     * @return external_function_parameters
     */
    public static function delete_default_parameters() {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'The context ID', VALUE_REQUIRED),
            'courseid' => new external_value(PARAM_INT, 'The course ID', VALUE_REQUIRED),
            'type' => new external_value(PARAM_TEXT, 'The interaction type', VALUE_REQUIRED),
        ]);
    }

    /**
     * Delete an interaction-type course default.
     *
     * @param int $contextid The context ID.
     * @param int $courseid The course ID.
     * @param string $type The interaction type.
     * @return array The result of the deletion.
     */
    public static function delete_default($contextid, $courseid, $type) {
        self::validate_parameters(self::delete_default_parameters(), [
            'contextid' => $contextid,
            'courseid' => $courseid,
            'type' => $type,
        ]);

        self::validate_manage_context($contextid);
        $courseid = \context::instance_by_id($contextid)->get_course_context()->instanceid;

        util::delete_default($courseid, $type);

        return ['status' => 'success', 'data' => $type];
    }

    /**
     * Delete default return fields
     *
     * @return \external_description
     */
    public static function delete_default_returns() {
        return self::default_returns();
    }

    /**
     * Get cover parameters
     *
     * @return external_function_parameters
     */
    public static function get_cover_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The course module ID'),
            'contextid' => new external_value(PARAM_INT, 'The module context ID'),
        ]);
    }

    /**
     * The cover of a start-screen-only flexbook for the current user, to redraw it when its popup closes.
     *
     * @param int $cmid The course module ID.
     * @param int $contextid The module context ID.
     * @return array
     */
    public static function get_cover($cmid, $contextid) {
        global $OUTPUT, $USER;
        self::validate_parameters(self::get_cover_parameters(), [
            'cmid' => $cmid,
            'contextid' => $contextid,
        ]);

        self::validate_view_context($contextid);
        $context = \context::instance_by_id($contextid);
        if ($context->contextlevel != CONTEXT_MODULE || $context->instanceid != $cmid) {
            throw new \moodle_exception('invalidcoursemodule', 'error');
        }

        [, $cm] = get_course_and_cm_from_cmid($cmid, 'flexbook');
        $cover = \mod_flexbook\local\cover::export($cm, (int) $USER->id);
        return [
            'overallcompletion' => $cover['overallcompletion'],
            'html' => $OUTPUT->render_from_template('mod_flexbook/cover', ['standalone' => true] + $cover),
        ];
    }

    /**
     * Get cover return fields
     *
     * @return external_single_structure
     */
    public static function get_cover_returns() {
        return new external_single_structure([
            'overallcompletion' => new external_value(PARAM_BOOL, 'Whether the activity is complete'),
            'html' => new external_value(PARAM_RAW, 'The cover HTML'),
        ]);
    }
}
