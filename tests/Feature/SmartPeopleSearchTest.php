<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmartPeopleSearchTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(string $role, string $name): User
    {
        $u = uniqid();
        return User::create([
            'name' => $name,
            'email' => $role . '_' . $u . '@sms.test',
            'username' => $role . '_' . $u,
            'user_type' => $role,
            'code' => strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'password' => Hash::make('Secret123!'),
            'photo' => 'global_assets/images/user.png',
        ]);
    }

    public function test_librarian_and_staff_can_progressively_search_students_staff_and_members()
    {
        $librarian = $this->makeUser('librarian', 'Librarian Sita');
        $teacher = $this->makeUser('teacher', 'Teacher Aarav ' . uniqid());
        $studentUser = $this->makeUser('student', 'Student Bikash ' . uniqid());

        $classType = ClassType::first() ?: ClassType::create(['name' => 'Primary', 'code' => 'P']);
        $myClass = MyClass::first() ?: MyClass::create(['name' => 'Grade 1', 'class_type_id' => $classType->id]);
        $section = Section::where('my_class_id', $myClass->id)->first()
            ?: Section::create(['name' => 'A', 'my_class_id' => $myClass->id, 'active' => 1]);

        $admNo = 'ADM-SMRT-' . rand(1000, 9999);
        $sr = StudentRecord::create([
            'user_id' => $studentUser->id,
            'my_class_id' => $myClass->id,
            'section_id' => $section->id,
            'adm_no' => $admNo,
            'year_admitted' => date('Y'),
            'session' => Qs::getCurrentSession(),
        ]);

        // Search library members by admission number
        $memberRes = $this->actingAs($librarian)
            ->getJson(route('ajax.search_people', ['type' => 'member', 'q' => $admNo]))
            ->assertStatus(200);
        $this->assertCount(1, $memberRes->json('results'));
        $this->assertEquals($studentUser->id, $memberRes->json('results.0.id'));
        $this->assertStringContainsString($admNo, $memberRes->json('results.0.text'));

        // Search staff
        $staffRes = $this->actingAs($librarian)
            ->getJson(route('ajax.search_people', ['type' => 'staff', 'q' => $teacher->name]))
            ->assertStatus(200);
        $this->assertCount(1, $staffRes->json('results'));
        $this->assertEquals($teacher->id, $staffRes->json('results.0.id'));

        // Search student_record returns student_records.id
        $srRes = $this->actingAs($librarian)
            ->getJson(route('ajax.search_people', ['type' => 'student_record', 'q' => $admNo]))
            ->assertStatus(200);
        $this->assertCount(1, $srRes->json('results'));
        $this->assertEquals($sr->id, $srRes->json('results.0.id'));

        // Search books by title or ISBN
        $bookIsbn = '978-9937-' . rand(1000, 9999);
        $book = \App\Models\Book::create([
            'name' => 'Smart Search Physics ' . uniqid(),
            'author' => 'Dr. Sharma',
            'isbn' => $bookIsbn,
            'total_copies' => 5,
            'issued_copies' => 1,
        ]);
        $bookRes = $this->actingAs($librarian)
            ->getJson(route('ajax.search_people', ['type' => 'book', 'q' => $bookIsbn]))
            ->assertStatus(200);
        $this->assertCount(1, $bookRes->json('results'));
        $this->assertEquals($book->id, $bookRes->json('results.0.id'));
        $this->assertStringContainsString('Available: 4', $bookRes->json('results.0.text'));

        // Search fee_structure
        $fee = \App\Models\Payment::create([
            'title' => 'Smart Exam Fee ' . uniqid(),
            'amount' => 750,
            'my_class_id' => $myClass->id,
            'year' => Qs::getCurrentSession(),
            'ref_no' => 'FEE-' . uniqid(),
        ]);
        $feeRes = $this->actingAs($librarian)
            ->getJson(route('ajax.search_people', ['type' => 'fee_structure', 'q' => $fee->ref_no, 'class_id' => $myClass->id]))
            ->assertStatus(200);
        $this->assertCount(1, $feeRes->json('results'));
        $this->assertEquals($fee->id, $feeRes->json('results.0.id'));
    }

    public function test_students_and_parents_cannot_enumerate_directory_via_smart_search()
    {
        $student = $this->makeUser('student', 'Student Guard');
        $parent = $this->makeUser('parent', 'Parent Guard');

        foreach ([$student, $parent] as $user) {
            $this->actingAs($user)
                ->getJson(route('ajax.search_people', ['type' => 'student', 'q' => 'a']))
                ->assertStatus(403);
            $this->actingAs($user)
                ->getJson(route('ajax.search_people', ['type' => 'staff', 'q' => 'a']))
                ->assertStatus(403);
            $this->actingAs($user)
                ->getJson(route('ajax.search_people', ['type' => 'member', 'q' => 'a']))
                ->assertStatus(403);
        }
    }
}
