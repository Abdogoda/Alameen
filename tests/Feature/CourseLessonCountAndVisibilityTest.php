<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ClinicalTask;
use App\Models\Course;
use App\Models\Level;
use App\Models\Role;
use App\Models\User;
use App\Models\Video;
use App\Services\Course\CourseEnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseLessonCountAndVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create([
            'name' => 'Super Admin',
            'slug' => 'super-admin',
            'description' => 'Full administrative access',
            'permissions' => ['*'],
        ]);

        $this->admin = Admin::create([
            'role_id' => $role->id,
            'name' => 'Admin User',
            'email' => 'admin@alameen.test',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->course = Course::create([
            'title_ar' => 'كورس الاضطرابات العصبية',
            'slug' => 'neuro-disorders',
            'price' => 800,
            'access_duration_days' => 90,
            'is_published' => true,
        ]);
    }

    public function test_admin_course_show_displays_total_count_and_standalone_lessons(): void
    {
        $level = Level::create([
            'course_id' => $this->course->id,
            'title_ar' => 'المستوى الأول',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        Video::create([
            'course_id' => $this->course->id,
            'level_id' => $level->id,
            'title_ar' => 'درس داخل المستوى',
            'slug' => 'level-lesson-1',
            'video_source' => 'link',
            'video_url' => 'https://example.com/1.mp4',
            'duration_seconds' => 600,
            'sort_order' => 1,
            'is_published' => true,
        ]);

        Video::create([
            'course_id' => $this->course->id,
            'level_id' => null,
            'title_ar' => 'درس بدون مستوى',
            'slug' => 'standalone-lesson-1',
            'video_source' => 'link',
            'video_url' => 'https://example.com/2.mp4',
            'duration_seconds' => 600,
            'sort_order' => 2,
            'is_published' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.courses.show', $this->course));

        $response->assertOk();
        $response->assertViewHas('totalVideosCount', 2);
        $response->assertSee('درس داخل المستوى');
        $response->assertSee('درس بدون مستوى');
        $response->assertSee('دروس عامة غير مرتبطة بمستوى');
        $response->assertSee('id="bulk-settings-btn"', false);
        $response->assertSee('!text-[#012383]', false);
        $response->assertSee('إعدادات المحدد');
    }

    public function test_student_lesson_sidebar_displays_both_level_and_standalone_lessons(): void
    {
        $student = User::factory()->create(['status' => 'active']);
        app(CourseEnrollmentService::class)->enroll($student, $this->course);

        $level = Level::create([
            'course_id' => $this->course->id,
            'title_ar' => 'المستوى الأول',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        $levelVideo = Video::create([
            'course_id' => $this->course->id,
            'level_id' => $level->id,
            'title_ar' => 'درس المستوى الأول',
            'slug' => 'level-video',
            'video_source' => 'link',
            'video_url' => 'https://example.com/1.mp4',
            'duration_seconds' => 600,
            'sort_order' => 1,
            'is_published' => true,
        ]);

        Video::create([
            'course_id' => $this->course->id,
            'level_id' => null,
            'title_ar' => 'درس مستقل إضافي',
            'slug' => 'standalone-video',
            'video_source' => 'link',
            'video_url' => 'https://example.com/2.mp4',
            'duration_seconds' => 600,
            'sort_order' => 2,
            'is_published' => true,
        ]);

        $response = $this->actingAs($student)
            ->get(route('lessons.show', [$this->course->slug, $levelVideo->slug]));

        $response->assertOk();
        $response->assertSee('درس المستوى الأول');
        $response->assertSee('درس مستقل إضافي');
    }

    public function test_deleting_level_also_deletes_its_lessons_and_clinical_tasks(): void
    {
        $level = Level::create([
            'course_id' => $this->course->id,
            'title_ar' => 'مستوى للحذف',
            'sort_order' => 1,
        ]);

        $video = Video::create([
            'course_id' => $this->course->id,
            'level_id' => $level->id,
            'title_ar' => 'درس تابع للمستوى',
            'slug' => 'video-in-deleted-level',
            'video_source' => 'link',
            'video_url' => 'https://example.com/del.mp4',
            'duration_seconds' => 600,
            'sort_order' => 1,
        ]);

        $task = ClinicalTask::create([
            'course_id' => $this->course->id,
            'video_id' => $video->id,
            'title_ar' => 'مهمة الدرس',
            'max_score' => 100,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.courses.levels.destroy', [$this->course, $level]), [
                'admin_password' => 'password123',
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('levels', ['id' => $level->id]);
        $this->assertDatabaseMissing('videos', ['id' => $video->id]);
        $this->assertDatabaseMissing('clinical_tasks', ['id' => $task->id]);
    }

    public function test_empty_course_does_not_auto_seed_demo_lessons_or_show_fake_dashboard_counts(): void
    {
        app()->setLocale('ar');
        \Illuminate\Support\Facades\View::share('cmsSettings', app(\App\Services\Cms\SettingsService::class));

        $student = User::factory()->create(['status' => 'active']);

        $this->actingAs($student)->get(route('courses.index'))->assertOk();
        $this->assertSame(0, $this->course->videos()->count());
        $this->assertSame(0, $this->course->levels()->count());

        $dashboard = $this->actingAs($student)->withSession(['locale' => 'ar'])->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertViewHas('isDemo', false);
        $dashboard->assertViewHas('stats', fn (array $stats): bool => $stats['total_enrolled'] === 0 && $stats['total_lessons'] === 0);
        $dashboard->assertDontSee('٢٠ محاضرة تدريبية');
        $dashboard->assertSee('لم تسجّل في أي دورة تدريبية بعد');

        $details = $this->actingAs($student)->get(route('courses.show', $this->course->slug));
        $details->assertOk();
        $details->assertSee("openModal('modal-upload-receipt')", false);
        $details->assertDontSee("classList.remove('hidden')", false);
    }
}
