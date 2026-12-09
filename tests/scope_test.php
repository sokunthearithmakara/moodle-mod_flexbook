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

namespace mod_flexbook;

use mod_flexbook\external\actions;

/**
 * Tests that requests only reach records of the activity they were authorised for.
 *
 * @package    mod_flexbook
 * @category   test
 * @copyright  2024 Sokunthearith Makara <sokunthearithmakara@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_flexbook\external\actions
 * @covers     \mod_flexbook\util
 * @covers     \mod_flexbook\form\base_form::get_data
 */
final class scope_test extends \advanced_testcase {
    /** @var \stdClass Course of activity A. */
    private $course;
    /** @var \stdClass Activity A. */
    private $instance;
    /** @var \stdClass Course module of A. */
    private $cm;
    /** @var \context_module Context of A. */
    private $context;
    /** @var \stdClass Interaction of A. */
    private $item;
    /** @var \stdClass Activity B, in another course. */
    private $other;
    /** @var \stdClass Course module of B. */
    private $othercm;
    /** @var \context_module Context of B. */
    private $othercontext;
    /** @var \stdClass Interaction of B. */
    private $otheritem;
    /** @var \stdClass Editing teacher of A only. */
    private $teacher;
    /** @var \stdClass Student of A only. */
    private $student;

    /**
     * Two activities in two courses, with a teacher and a student in the first.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_flexbook');

        $this->course = $this->getDataGenerator()->create_course();
        $this->instance = $generator->create_instance(['course' => $this->course->id]);
        $this->cm = get_coursemodule_from_instance('flexbook', $this->instance->id, 0, false, MUST_EXIST);
        $this->context = \context_module::instance($this->cm->id);
        $this->item = $generator->create_item($this->instance, ['title' => 'Mine', 'content' => 'mine']);

        $othercourse = $this->getDataGenerator()->create_course();
        $this->other = $generator->create_instance(['course' => $othercourse->id]);
        $this->othercm = get_coursemodule_from_instance('flexbook', $this->other->id, 0, false, MUST_EXIST);
        $this->othercontext = \context_module::instance($this->othercm->id);
        $this->otheritem = $generator->create_item($this->other, ['title' => 'Theirs', 'content' => 'secret']);

        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
    }

    /**
     * A completion record of activity B for a user.
     *
     * @param int $userid
     * @return int The record id.
     */
    private function other_completion(int $userid): int {
        global $DB;
        return $DB->insert_record('flexbook_completion', (object) [
            'cmid' => $this->othercm->id,
            'courseid' => $this->other->course,
            'userid' => $userid,
            'timecreated' => time(),
            'timecompleted' => 0,
            'completeditems' => json_encode([(string) $this->otheritem->id]),
            'completiondetails' => json_encode([json_encode(['id' => $this->otheritem->id, 'xp' => 10])]),
            'completionpercentage' => 100,
            'xp' => 10,
            'details' => '{}',
        ]);
    }

    /**
     * Copy, delete and quick edit work on this activity's items only.
     */
    public function test_item_actions_are_scoped(): void {
        global $DB;
        $this->setUser($this->teacher);
        $ctx = $this->context->id;

        $copy = json_decode(actions::duplicate($ctx, $this->item->id)['data']);
        $this->assertEquals($this->cm->id, $copy->cmid);
        $edited = json_decode(actions::quick_edit($ctx, $this->item->id, 'title', 'Renamed')['data']);
        $this->assertEquals('Renamed', $edited->title);

        $calls = [
            'duplicate' => fn() => actions::duplicate($ctx, $this->otheritem->id),
            'quick_edit' => fn() => actions::quick_edit($ctx, $this->otheritem->id, 'title', 'Hijacked'),
            'delete' => fn() => actions::delete($ctx, $this->otheritem->id, $this->othercm->id),
            'move' => fn() => actions::quick_edit($ctx, $this->item->id, 'annotationid', $this->other->id),
            'sequence' => fn() => actions::update_sequence($ctx, $this->other->id, (string) $this->otheritem->id),
            'download' => fn() => actions::download_items($ctx, $this->cm->id, $this->course->id, json_encode([
                ['id' => $this->otheritem->id, 'type' => 'richtext'],
            ])),
        ];
        foreach ($calls as $name => $call) {
            try {
                $call();
                $this->fail("$name reached another activity.");
            } catch (\moodle_exception $e) {
                $this->assertTrue(true);
            }
        }
        $stored = $DB->get_record('flexbook_items', ['id' => $this->otheritem->id], '*', MUST_EXIST);
        $this->assertEquals('Theirs', $stored->title);
        $this->assertEquals($this->instance->id, $DB->get_field('flexbook_items', 'annotationid', ['id' => $this->item->id]));
        $this->assertEquals(1, $DB->count_records('flexbook_items', ['cmid' => $this->othercm->id]));
    }

    /**
     * New interactions land in this activity whatever ids are posted.
     */
    public function test_create_interaction_ids_come_from_context(): void {
        global $DB;
        $this->setUser($this->teacher);
        $result = actions::create_interaction(
            $this->context->id,
            $this->other->course,
            $this->othercm->id,
            $this->other->id,
            'richtext',
            'Created'
        );
        $id = json_decode($result['data'])->id;
        $record = $DB->get_record('flexbook_items', ['id' => $id], '*', MUST_EXIST);
        $this->assertEquals($this->cm->id, $record->cmid);
        $this->assertEquals($this->instance->id, $record->annotationid);
        $this->assertEquals($this->course->id, $record->courseid);
        $this->assertEquals($this->context->id, $record->contextid);
        $this->assertEquals(0, $DB->count_records('flexbook_items', ['cmid' => $this->othercm->id, 'title' => 'Created']));
    }

    /**
     * Pasting copies the stored source and needs edit rights in its activity.
     */
    public function test_import_items_uses_source_rows(): void {
        global $DB;
        $this->getDataGenerator()->enrol_user($this->teacher->id, $this->other->course, 'editingteacher');
        $this->setUser($this->teacher);

        $result = actions::import_items($this->context->id, 0, 0, 0, 0, 0, json_encode([[
            'id' => $this->otheritem->id,
            'title' => 'Pasted',
            'content' => 'forged',
            'xp' => 999,
            'cmid' => $this->othercm->id,
        ]]));
        $copied = json_decode($result['data']);
        $this->assertCount(1, $copied);
        $record = $DB->get_record('flexbook_items', ['id' => $copied[0]->id], '*', MUST_EXIST);
        $this->assertEquals($this->cm->id, $record->cmid);
        $this->assertEquals($this->context->id, $record->contextid);
        $this->assertEquals('Pasted', $record->title);
        $this->assertEquals('secret', $record->content);
        $this->assertEquals($this->otheritem->xp, $record->xp);

        // Without edit rights in the source activity the paste is refused.
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $this->expectException(\required_capability_exception::class);
        actions::import_items($this->context->id, 0, 0, 0, 0, 0, json_encode([['id' => $this->otheritem->id]]));
    }

    /**
     * A student saves progress for themself in this activity, never for another user or activity.
     */
    public function test_save_progress_is_own_and_scoped(): void {
        global $DB;
        $this->setUser($this->student);
        $save = fn($uid) => actions::save_progress(
            $this->context->id,
            $this->other->id,
            false,
            $uid,
            50,
            0,
            0,
            0,
            5,
            '[]',
            '{}',
            '',
            'richtext',
            $this->othercm->id,
            0,
            0,
            $this->other->course
        );

        $save($this->student->id);
        $record = $DB->get_record('flexbook_completion', ['userid' => $this->student->id], '*', MUST_EXIST);
        $this->assertEquals($this->cm->id, $record->cmid);
        $this->assertEquals($this->course->id, $record->courseid);
        $this->assertFalse($DB->record_exists('flexbook_completion', ['cmid' => $this->othercm->id]));

        $this->expectException(\moodle_exception::class);
        $save($this->teacher->id);
    }

    /**
     * A student cannot touch completion records of another user or activity.
     */
    public function test_completion_records_are_scoped(): void {
        global $DB;
        $otherstudent = $this->getDataGenerator()->create_user();
        $foreign = $this->other_completion($otherstudent->id);
        $before = $DB->get_record('flexbook_completion', ['id' => $foreign]);
        $ctx = $this->context->id;

        $this->setUser($this->student);
        $studentcalls = [
            'save_interaction_data' => fn() => actions::save_interaction_data($ctx, $foreign, '{"x":1}', 0, true),
            'delete_own_completion_data' => fn() => actions::delete_own_completion_data(
                $ctx,
                $foreign,
                $this->otheritem->id,
                $this->student->id
            ),
            'delete_progress' => fn() => actions::delete_progress($ctx, $this->cm->id, (string) $foreign, $this->course->id),
        ];
        $this->setUser($this->teacher);
        $teachercalls = [
            'delete_completion_data' => fn() => actions::delete_completion_data($ctx, $foreign, $this->otheritem->id, 0),
            'override_completion_xp' => fn() => actions::override_completion_xp(
                $ctx,
                $foreign,
                $this->otheritem->id,
                0,
                1
            ),
            'delete_progress' => fn() => actions::delete_progress($ctx, $this->cm->id, (string) $foreign, $this->course->id),
            'report' => fn() => actions::get_report_data($ctx, $this->othercm->id),
        ];
        foreach (['student' => [$this->student, $studentcalls], 'teacher' => [$this->teacher, $teachercalls]] as $who => $set) {
            $this->setUser($set[0]);
            foreach ($set[1] as $name => $call) {
                try {
                    $result = $call();
                    $this->assertEquals('error', $result['status'] ?? '', "$who $name reached another activity.");
                } catch (\moodle_exception $e) {
                    $this->assertTrue(true);
                }
            }
        }
        $this->assertEquals($before, $DB->get_record('flexbook_completion', ['id' => $foreign]));
    }

    /**
     * Logs are saved as the current user for this activity, and only reports read others'.
     */
    public function test_logs_are_scoped(): void {
        global $DB;
        $this->setUser($this->student);
        $ctx = $this->context->id;

        actions::save_log($ctx, $this->student->id, $this->item->id, $this->othercm->id, '{"text1":"mine"}', 1);
        $log = $DB->get_record('flexbook_log', ['userid' => $this->student->id], '*', MUST_EXIST);
        $this->assertEquals($this->cm->id, $log->cmid);

        foreach (
            [
                fn() => actions::save_log($ctx, $this->teacher->id, $this->item->id, $this->cm->id, '{"text1":"x"}', 1),
                fn() => actions::save_log($ctx, $this->student->id, $this->otheritem->id, $this->cm->id, '{"text1":"x"}', 1),
                fn() => actions::get_logs($ctx, (string) $this->teacher->id, $this->item->id),
                fn() => actions::get_logs($ctx, (string) $this->student->id, $this->otheritem->id),
            ] as $i => $call
        ) {
            try {
                $call();
                $this->fail("Log call $i was allowed.");
            } catch (\moodle_exception $e) {
                $this->assertTrue(true);
            }
        }
        $this->assertEquals(1, $DB->count_records('flexbook_log'));

        $own = json_decode(actions::get_logs($ctx, (string) $this->student->id, 0)['data']);
        $this->assertCount(1, $own);

        $this->setUser($this->teacher);
        $all = json_decode(actions::get_logs($ctx, $this->student->id . ',' . $this->teacher->id, $this->item->id)['data']);
        $this->assertCount(1, $all);
    }

    /**
     * Course defaults are saved for the course of the context.
     */
    public function test_defaults_use_context_course(): void {
        global $DB;
        $this->setUser($this->teacher);
        actions::save_defaults($this->context->id, $this->other->course, json_encode([['type' => 'richtext', 'xp' => 3]]));
        $this->assertTrue($DB->record_exists('flexbook_defaults', ['courseid' => $this->course->id, 'type' => 'richtext']));
        $this->assertFalse($DB->record_exists('flexbook_defaults', ['courseid' => $this->other->course]));
    }

    /**
     * Submit the rich text Flexbook form for activity A.
     *
     * @param array $data The submitted values.
     * @return \stdClass|null
     */
    private function form_data(array $data) {
        $data += [
            'contextid' => $this->context->id,
            'type' => 'richtext',
            'title' => 'Form',
            'timestamp' => 0,
            'content' => ['text' => 'Body', 'format' => FORMAT_HTML, 'itemid' => 0],
        ];
        $formdata = \ivplugin_richtext\fbform::mock_ajax_submit($data);
        $form = new \ivplugin_richtext\fbform(null, null, 'post', '', [], true, $formdata, true);
        $form->set_data_for_dynamic_submission();
        return $form->get_data();
    }

    /**
     * The item form always saves into the activity of its context.
     */
    public function test_form_ids_come_from_context(): void {
        $this->setAdminUser();
        $data = $this->form_data([
            'id' => 0,
            'courseid' => $this->other->course,
            'cmid' => $this->othercm->id,
            'annotationid' => $this->other->id,
        ]);
        $this->assertNotNull($data);
        $this->assertEquals($this->context->id, $data->contextid);
        $this->assertEquals($this->cm->id, $data->cmid);
        $this->assertEquals($this->course->id, $data->courseid);
        $this->assertEquals($this->instance->id, $data->annotationid);

        $this->expectException(\moodle_exception::class);
        $this->form_data(['id' => $this->otheritem->id]);
    }
}
