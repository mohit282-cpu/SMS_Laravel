<?php

namespace Tests\Feature;

use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Section;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SectionValidationTest extends TestCase
{
    use DatabaseTransactions;

    protected function getAdmin(): User
    {
        return User::where('user_type', 'super_admin')->first()
            ?? User::where('user_type', 'admin')->first();
    }

    public function test_duplicate_section_name_in_same_class_returns_422_instead_of_500()
    {
        $admin = $this->getAdmin();
        $ct = ClassType::first();
        $class = MyClass::create(['name' => 'Test Sec Class ' . uniqid(), 'class_type_id' => $ct->id]);
        Section::create(['name' => 'A', 'my_class_id' => $class->id, 'active' => 1]);

        $res = $this->actingAs($admin)->postJson(route('sections.store'), [
            'name' => 'A',
            'my_class_id' => $class->id,
        ]);

        $res->assertStatus(422);
        $res->assertJsonValidationErrors(['name']);
    }

    public function test_updating_section_to_existing_name_in_same_class_returns_422()
    {
        $admin = $this->getAdmin();
        $ct = ClassType::first();
        $class = MyClass::create(['name' => 'Test Sec Class ' . uniqid(), 'class_type_id' => $ct->id]);
        Section::create(['name' => 'A', 'my_class_id' => $class->id, 'active' => 1]);
        $secB = Section::create(['name' => 'B', 'my_class_id' => $class->id, 'active' => 0]);

        $res = $this->actingAs($admin)->putJson(route('sections.update', $secB->id), [
            'name' => 'A',
        ]);

        $res->assertStatus(422);
        $res->assertJsonValidationErrors(['name']);
    }

    public function test_can_update_section_name_with_hashed_or_empty_teacher_id()
    {
        $admin = $this->getAdmin();
        $teacher = User::where('user_type', 'teacher')->first();
        $ct = ClassType::first();
        $class = MyClass::create(['name' => 'Test Sec Class ' . uniqid(), 'class_type_id' => $ct->id]);
        $sec = Section::create(['name' => 'A', 'my_class_id' => $class->id, 'active' => 1]);

        // Update with hashed teacher_id
        $res1 = $this->actingAs($admin)->post(route('sections.update', $sec->id), [
            '_method' => 'PUT',
            'name' => 'o',
            'teacher_id' => $teacher ? \App\Helpers\Qs::hash($teacher->id) : '',
        ]);
        $res1->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertDatabaseHas('sections', [
            'id' => $sec->id,
            'name' => 'o',
            'teacher_id' => $teacher ? $teacher->id : null,
        ]);

        // Update with empty teacher_id (unassigned)
        $res2 = $this->actingAs($admin)->post(route('sections.update', $sec->id), [
            '_method' => 'PUT',
            'name' => 'p',
            'teacher_id' => '',
        ]);
        $res2->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertDatabaseHas('sections', [
            'id' => $sec->id,
            'name' => 'p',
            'teacher_id' => null,
        ]);
    }
}
