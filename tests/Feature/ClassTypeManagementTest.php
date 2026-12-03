<?php

namespace Tests\Feature;

use App\Models\ClassType;
use App\Models\MyClass;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ClassTypeManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function getAdmin(): User
    {
        return User::where('user_type', 'super_admin')->first()
            ?? User::where('user_type', 'admin')->first();
    }

    public function test_classes_page_displays_class_level_management_controls()
    {
        $admin = $this->getAdmin();

        $res = $this->actingAs($admin)->get(route('classes.index'));
        $res->assertStatus(200);
        $res->assertSee('Class Levels / Types');
        $res->assertSee('Add Level');
        $res->assertSee('Edit Selected');
        $res->assertSee('classTypeModal');
    }

    public function test_admin_can_create_update_and_delete_unused_class_type()
    {
        $admin = $this->getAdmin();

        // Create with auto-generated code
        $createRes = $this->actingAs($admin)->postJson(route('class_types.store'), [
            'name' => 'Montessori Wing',
            'code' => '',
        ]);
        $createRes->assertStatus(200)->assertJson(['ok' => true]);
        $ctId = $createRes->json('class_type.id');
        $this->assertDatabaseHas('class_types', ['id' => $ctId, 'name' => 'Montessori Wing']);

        // Update
        $updateRes = $this->actingAs($admin)->putJson(route('class_types.update', $ctId), [
            'name' => 'Montessori Early Wing',
            'code' => 'MEW',
        ]);
        $updateRes->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertDatabaseHas('class_types', ['id' => $ctId, 'name' => 'Montessori Early Wing', 'code' => 'MEW']);

        // Delete unused
        $delRes = $this->actingAs($admin)->deleteJson(route('class_types.destroy', $ctId));
        $delRes->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertDatabaseMissing('class_types', ['id' => $ctId]);
    }

    public function test_cannot_delete_class_type_in_use_by_class()
    {
        $admin = $this->getAdmin();
        $ct = ClassType::create(['name' => 'Diploma Tier', 'code' => 'DPT']);
        MyClass::create(['name' => 'Diploma Year 1', 'class_type_id' => $ct->id]);

        $res = $this->actingAs($admin)->deleteJson(route('class_types.destroy', $ct->id));
        $res->assertStatus(422)->assertJson(['ok' => false]);
        $this->assertDatabaseHas('class_types', ['id' => $ct->id]);
    }

    public function test_non_admin_cannot_manage_class_types()
    {
        $student = User::where('user_type', 'student')->first();

        $res = $this->actingAs($student)->postJson(route('class_types.store'), [
            'name' => 'Unauthorized Level',
        ]);
        $this->assertTrue(in_array($res->getStatusCode(), [403, 302]));
    }
}
