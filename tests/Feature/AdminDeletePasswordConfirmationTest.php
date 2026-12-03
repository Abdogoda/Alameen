<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Level;
use App\Models\Role;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDeletePasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    protected Role $role;

    protected Admin $admin;

    protected Course $course;

    protected Level $level;

    protected Video $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->role = Role::create([
            'name' => 'Super Admin',
            'slug' => 'super_admin',
            'description' => 'Full administrative access',
            'permissions' => ['*'],
            'is_system' => true,
        ]);

        $this->admin = Admin::create([
            'role_id' => $this->role->id,
            'name' => 'Primary Admin',
            'email' => 'primary-admin@alameen.test',
            'password' => Hash::make('correct-admin-pass'),
            'is_active' => true,
        ]);

        $this->course = Course::create([
            'title_ar' => 'كورس اختبار الحذف',
            'slug' => 'delete-test-course',
            'price' => 500,
            'access_duration_days' => 60,
            'is_published' => true,
        ]);

        $this->level = Level::create([
            'course_id' => $this->course->id,
            'title_ar' => 'مستوى اختبار الحذف',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        $this->lesson = Video::create([
            'course_id' => $this->course->id,
            'level_id' => $this->level->id,
            'title_ar' => 'درس اختبار الحذف',
            'slug' => 'delete-test-lesson',
            'video_source' => 'link',
            'video_url' => 'https://example.com/lesson.mp4',
            'duration_seconds' => 300,
            'sort_order' => 1,
            'is_published' => true,
        ]);
    }

    public function test_admin_views_include_password_confirmation_triggers_for_all_delete_actions(): void
    {
        $coursesIndex = $this->actingAs($this->admin, 'admin')->get(route('admin.courses.index'));
        $coursesIndex->assertOk();
        $coursesIndex->assertSee('alameen-confirm-password-input', false);
        $coursesIndex->assertSee('data-confirm-password="true"', false);

        $courseEdit = $this->actingAs($this->admin, 'admin')->get(route('admin.courses.edit', $this->course));
        $courseEdit->assertOk();
        $courseEdit->assertSee('requirePassword: true', false);
        $courseEdit->assertSee('delete-course-admin-password', false);

        $courseShow = $this->actingAs($this->admin, 'admin')->get(route('admin.courses.show', $this->course));
        $courseShow->assertOk();
        $courseShow->assertSee('data-confirm-password="true"', false);
        $courseShow->assertSee('requirePassword: true', false);
        $courseShow->assertSee('bulk-delete-admin-password', false);

        $adminsIndex = $this->actingAs($this->admin, 'admin')->get(route('admin.admins.index'));
        $adminsIndex->assertOk();
        $adminsIndex->assertSee('alameen-confirm-password-input', false);
    }

    public function test_deleting_course_requires_valid_admin_password(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.courses.destroy', $this->course))
            ->assertSessionHasErrors('admin_password');
        $this->assertDatabaseHas('courses', ['id' => $this->course->id]);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.courses.destroy', $this->course), ['admin_password' => 'wrong-pass'])
            ->assertSessionHasErrors('admin_password');
        $this->assertDatabaseHas('courses', ['id' => $this->course->id]);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.courses.destroy', $this->course), ['admin_password' => 'correct-admin-pass'])
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('courses', ['id' => $this->course->id]);
    }

    public function test_deleting_level_requires_valid_admin_password(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.courses.levels.destroy', [$this->course, $this->level]))
            ->assertSessionHasErrors('admin_password');
        $this->assertDatabaseHas('levels', ['id' => $this->level->id]);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.courses.levels.destroy', [$this->course, $this->level]), ['admin_password' => 'wrong-pass'])
            ->assertSessionHasErrors('admin_password');
        $this->assertDatabaseHas('levels', ['id' => $this->level->id]);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.courses.levels.destroy', [$this->course, $this->level]), ['admin_password' => 'correct-admin-pass'])
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('levels', ['id' => $this->level->id]);
    }

    public function test_deleting_single_or_bulk_lessons_requires_valid_admin_password(): void
    {
        $secondLesson = Video::create([
            'course_id' => $this->course->id,
            'level_id' => $this->level->id,
            'title_ar' => 'درس ثاني',
            'slug' => 'delete-test-lesson-2',
            'video_source' => 'link',
            'video_url' => 'https://example.com/lesson2.mp4',
            'duration_seconds' => 300,
            'sort_order' => 2,
            'is_published' => true,
        ]);

        // Single lesson delete rejects missing/wrong password
        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.courses.videos.destroy', [$this->course, $this->lesson]))
            ->assertSessionHasErrors('admin_password');
        $this->assertDatabaseHas('videos', ['id' => $this->lesson->id]);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.courses.videos.destroy', [$this->course, $this->lesson]), ['admin_password' => 'wrong-pass'])
            ->assertSessionHasErrors('admin_password');
        $this->assertDatabaseHas('videos', ['id' => $this->lesson->id]);

        // Bulk delete rejects missing/wrong password
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.courses.videos.settings.apply', $this->course), [
                'scope' => 'bulk',
                'bulk_action' => 'delete',
                'video_ids' => [$this->lesson->id, $secondLesson->id],
            ])
            ->assertSessionHasErrors('admin_password');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.courses.videos.settings.apply', $this->course), [
                'scope' => 'bulk',
                'bulk_action' => 'delete',
                'video_ids' => [$this->lesson->id, $secondLesson->id],
                'admin_password' => 'wrong-pass',
            ])
            ->assertSessionHasErrors('admin_password');
        $this->assertDatabaseHas('videos', ['id' => $this->lesson->id]);
        $this->assertDatabaseHas('videos', ['id' => $secondLesson->id]);

        // Non-delete bulk settings still work without password
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.courses.videos.settings.apply', $this->course), [
                'scope' => 'bulk',
                'bulk_action' => 'update_settings',
                'video_ids' => [$secondLesson->id],
                'min_completion_percentage' => 90,
            ])
            ->assertSessionHas('success');

        // Valid admin password deletes single and bulk lessons
        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.courses.videos.destroy', [$this->course, $this->lesson]), ['admin_password' => 'correct-admin-pass'])
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('videos', ['id' => $this->lesson->id]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.courses.videos.settings.apply', $this->course), [
                'scope' => 'bulk',
                'bulk_action' => 'delete',
                'video_ids' => [$secondLesson->id],
                'admin_password' => 'correct-admin-pass',
            ])
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('videos', ['id' => $secondLesson->id]);
    }

    public function test_deleting_student_or_admin_user_requires_valid_admin_password(): void
    {
        $student = User::factory()->create();
        $targetAdmin = Admin::create([
            'role_id' => $this->role->id,
            'name' => 'Secondary Admin',
            'email' => 'secondary-admin@alameen.test',
            'password' => Hash::make('other-pass'),
            'is_active' => true,
        ]);

        // Student user deletion
        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.students.destroy', $student), ['admin_password' => 'wrong-pass'])
            ->assertSessionHasErrors('admin_password');
        $this->assertDatabaseHas('users', ['id' => $student->id]);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.students.destroy', $student), ['admin_password' => 'correct-admin-pass'])
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $student->id]);

        // Admin user deletion
        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.admins.destroy', $targetAdmin))
            ->assertSessionHasErrors('admin_password');
        $this->assertDatabaseHas('admins', ['id' => $targetAdmin->id]);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.admins.destroy', $targetAdmin), ['admin_password' => 'wrong-pass'])
            ->assertSessionHasErrors('admin_password');
        $this->assertDatabaseHas('admins', ['id' => $targetAdmin->id]);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.admins.destroy', $targetAdmin), ['admin_password' => 'correct-admin-pass'])
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('admins', ['id' => $targetAdmin->id]);
    }
}
