<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Subject;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SubjectCreationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected MyClass $classA;
    protected MyClass $classB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('user_type', 'super_admin')->first()
            ?: User::factory()->create(['user_type' => 'super_admin']);

        $ct = ClassType::first() ?: ClassType::create(['name' => 'Secondary', 'code' => 'S']);
        $this->classA = MyClass::create(['name' => 'SubjTest Class A', 'class_type_id' => $ct->id]);
        $this->classB = MyClass::create(['name' => 'SubjTest Class B', 'class_type_id' => $ct->id]);
    }

    public function test_admin_can_create_and_update_subject_without_assigning_teacher(): void
    {
        $resp = $this->actingAs($this->admin)->postJson(route('subjects.store'), [
            'name' => 'Opt Computer Science',
            'slug' => '',
            'my_class_ids' => [$this->classA->id, $this->classB->id],
            'teacher_id' => '',
        ]);

        $resp->assertStatus(200)->assertJson(['ok' => true]);

        $subjA = Subject::where('my_class_id', $this->classA->id)->where('name', 'Opt Computer Science')->first();
        $this->assertNotNull($subjA);
        $this->assertNull($subjA->teacher_id);
        $this->assertSame('OPTCO', $subjA->slug);

        // Update without teacher still succeeds cleanly
        $upd = $this->actingAs($this->admin)->putJson(route('subjects.update', $subjA->id), [
            'name' => 'Opt Computer Science II',
            'slug' => 'OCS2',
            'my_class_id' => $this->classA->id,
            'teacher_id' => '',
        ]);
        $upd->assertStatus(200)->assertJson(['ok' => true]);

        // Duplicate creation returns 422 cleanly instead of 500
        $dup = $this->actingAs($this->admin)->postJson(route('subjects.store'), [
            'name' => 'Opt Computer Science II',
            'my_class_ids' => [$this->classA->id],
            'teacher_id' => '',
        ]);
        $dup->assertStatus(422)->assertJson(['ok' => false]);
    }

    public function test_admin_can_create_subject_with_hashed_teacher_id(): void
    {
        $teacher = User::factory()->create(['user_type' => 'teacher']);

        $resp = $this->actingAs($this->admin)->postJson(route('subjects.store'), [
            'name' => 'Nepali Sahitya',
            'slug' => 'NEPSA',
            'my_class_ids' => [$this->classA->id],
            'teacher_id' => Qs::hash($teacher->id),
        ]);

        $resp->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertDatabaseHas('subjects', [
            'my_class_id' => $this->classA->id,
            'name' => 'Nepali Sahitya',
            'teacher_id' => $teacher->id,
        ]);
    }
}
