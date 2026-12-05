<?php

namespace App\Http\Controllers;

use App\Helpers\Qs;
use App\Models\Book;
use App\Models\InventoryItem;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Repositories\LocationRepo;
use App\Repositories\MyClassRepo;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AjaxController extends Controller
{
    protected $loc, $my_class;

    public function __construct(LocationRepo $loc, MyClassRepo $my_class)
    {
        $this->loc = $loc;
        $this->my_class = $my_class;
    }

    public function get_lga($state_id)
    {
//        $state_id = Qs::decodeHash($state_id);
//        return ['id' => Qs::hash($q->id), 'name' => $q->name];

        $lgas = $this->loc->getLGAs($state_id);
        return $data = $lgas->map(function($q){
            return ['id' => $q->id, 'name' => $q->name];
        })->all();
    }

    public function get_class_sections($class_id)
    {
        $sections = $this->my_class->getClassSections($class_id);
        return $sections = $sections->map(function($q){
            return ['id' => $q->id, 'name' => $q->name];
        })->all();
    }

    public function get_class_subjects($class_id)
    {
        $sections = $this->my_class->getClassSections($class_id);
        $subjects = $this->my_class->findSubjectByClass($class_id);

        if(Qs::userIsTeacher()){
            $subjects = $this->my_class->findSubjectByTeacher(Auth::user()->id)->where('my_class_id', $class_id);
        }

        $d['sections'] = $sections->map(function($q){
            return ['id' => $q->id, 'name' => $q->name];
        })->all();
        $d['subjects'] = $subjects->map(function($q){
            return ['id' => $q->id, 'name' => $q->name];
        })->all();

        return $d;
    }

    /**
     * Progressive server-side search for students, staff, teachers, parents, and library members.
     * Returns Select2-compatible paginated JSON results.
     */
    public function searchPeople(Request $req)
    {
        $type = (string) $req->input('type', 'student');
        $allowedTypes = [
            'student',
            'student_record',
            'staff',
            'teacher',
            'parent',
            'member',
            'recipient',
            'book',
            'inventory_item',
            'fee_structure',
        ];
        if (!in_array($type, $allowedTypes, true)) {
            return response()->json(['results' => [], 'pagination' => ['more' => false]], 422);
        }

        // Only staff/team roles may query student/staff/internal directories
        if ($type !== 'recipient' && (Qs::userIsStudent() || Qs::userIsParent())) {
            abort(403);
        }

        $q = trim((string) $req->input('q', ''));
        $classId = $req->input('class_id');
        $page = max(1, (int) $req->input('page', 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        if ($type === 'book') {
            $query = Book::query();
            if ($q !== '') {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('author', 'like', $like)
                        ->orWhere('isbn', 'like', $like)
                        ->orWhere('location', 'like', $like);
                });
            }

            $rows = $query->orderBy('name')->offset($offset)->limit($perPage + 1)->get();
            $hasMore = $rows->count() > $perPage;
            $results = $rows->take($perPage)->map(function (Book $book) {
                $author = $book->author ? " - {$book->author}" : '';
                return [
                    'id' => (int) $book->id,
                    'text' => "{$book->name}{$author} (" . __('Available') . ": {$book->available_copies})",
                ];
            })->values();

            return response()->json(['results' => $results, 'pagination' => ['more' => $hasMore]]);
        }

        if ($type === 'inventory_item') {
            $query = InventoryItem::query();
            if ($q !== '') {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('item_code', 'like', $like)
                        ->orWhere('location', 'like', $like);
                });
            }

            $rows = $query->orderBy('name')->offset($offset)->limit($perPage + 1)->get();
            $hasMore = $rows->count() > $perPage;
            $results = $rows->take($perPage)->map(function (InventoryItem $item) {
                return [
                    'id' => (int) $item->id,
                    'text' => "{$item->name} ({$item->current_stock} {$item->unit})",
                ];
            })->values();

            return response()->json(['results' => $results, 'pagination' => ['more' => $hasMore]]);
        }

        if ($type === 'fee_structure') {
            $query = Payment::query()->where('year', Qs::getCurrentSession());
            if (!empty($classId)) {
                $query->where(function ($sub) use ($classId) {
                    $sub->where('my_class_id', (int) $classId)->orWhereNull('my_class_id');
                });
            }
            if ($q !== '') {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('title', 'like', $like)
                        ->orWhere('ref_no', 'like', $like);
                });
            }

            $rows = $query->orderBy('title')->offset($offset)->limit($perPage + 1)->get();
            $hasMore = $rows->count() > $perPage;
            $results = $rows->take($perPage)->map(function (Payment $fee) {
                return [
                    'id' => (int) $fee->id,
                    'text' => "{$fee->title} (NPR " . number_format((float) $fee->amount, 2) . ")",
                ];
            })->values();

            return response()->json(['results' => $results, 'pagination' => ['more' => $hasMore]]);
        }

        if ($type === 'student' || $type === 'student_record') {
            $query = StudentRecord::query()
                ->join('users', 'users.id', '=', 'student_records.user_id')
                ->leftJoin('my_classes', 'my_classes.id', '=', 'student_records.my_class_id')
                ->leftJoin('sections', 'sections.id', '=', 'student_records.section_id')
                ->where('student_records.grad', 0)
                ->where('users.user_type', 'student');

            if (!empty($classId)) {
                $query->where('student_records.my_class_id', (int) $classId);
            }

            if ($q !== '') {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('users.name', 'like', $like)
                        ->orWhere('users.email', 'like', $like)
                        ->orWhere('users.username', 'like', $like)
                        ->orWhere('student_records.adm_no', 'like', $like);
                });
            }

            $rows = $query->select([
                'student_records.id as sr_id',
                'users.id as user_id',
                'users.name',
                'student_records.adm_no',
                'my_classes.name as class_name',
                'sections.name as section_name',
            ])
                ->orderBy('users.name')
                ->offset($offset)
                ->limit($perPage + 1)
                ->get();

            $hasMore = $rows->count() > $perPage;
            $results = $rows->take($perPage)->map(function ($row) use ($type) {
                $meta = trim(implode(' • ', array_filter([
                    $row->adm_no ?: null,
                    trim(($row->class_name ?? '') . ' ' . ($row->section_name ?? '')) ?: null,
                ])));

                return [
                    'id' => $type === 'student_record' ? (int) $row->sr_id : (int) $row->user_id,
                    'text' => $meta !== '' ? "{$row->name} ({$meta})" : $row->name,
                ];
            })->values();

            return response()->json([
                'results' => $results,
                'pagination' => ['more' => $hasMore],
            ]);
        }

        $query = User::query();

        if ($type === 'staff') {
            $query->whereIn('users.user_type', ['super_admin', 'admin', 'teacher', 'accountant', 'librarian']);
        } elseif ($type === 'teacher') {
            $query->where('users.user_type', 'teacher');
        } elseif ($type === 'parent') {
            $query->where('users.user_type', 'parent');
        } elseif ($type === 'member') {
            $query->whereIn('users.user_type', ['student', 'super_admin', 'admin', 'teacher', 'accountant', 'librarian']);
        } elseif ($type === 'recipient') {
            $query->where('users.id', '!=', Auth::id());
        }

        $query->leftJoin('student_records', function ($join) {
            $join->on('student_records.user_id', '=', 'users.id')->where('student_records.grad', 0);
        })->leftJoin('my_classes', 'my_classes.id', '=', 'student_records.my_class_id');

        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('users.name', 'like', $like)
                    ->orWhere('users.email', 'like', $like)
                    ->orWhere('users.username', 'like', $like)
                    ->orWhere('users.phone', 'like', $like)
                    ->orWhere('student_records.adm_no', 'like', $like);
            });
        }

        $rows = $query->select([
            'users.id',
            'users.name',
            'users.user_type',
            'users.email',
            'student_records.adm_no',
            'my_classes.name as class_name',
        ])
            ->orderBy('users.name')
            ->offset($offset)
            ->limit($perPage + 1)
            ->get();

        $hasMore = $rows->count() > $perPage;
        $results = $rows->take($perPage)->map(function ($row) {
            $roleLabel = ucwords(str_replace('_', ' ', (string) $row->user_type));
            if ($row->user_type === 'student' && ($row->adm_no || $row->class_name)) {
                $detail = trim(implode(' • ', array_filter([$row->adm_no, $row->class_name])));
                $label = "{$row->name} (Student • {$detail})";
            } else {
                $label = "{$row->name} ({$roleLabel})";
            }

            return [
                'id' => (int) $row->id,
                'text' => $label,
            ];
        })->values();

        return response()->json([
            'results' => $results,
            'pagination' => ['more' => $hasMore],
        ]);
    }

    /**
     * Universal smart search for Super Admin & Admin panels.
     * Searches students, staff, teachers, parents, classes, sections, books, and inventory.
     */
    public function searchUniversal(Request $req)
    {
        if (!Qs::userIsSuperAdmin() && !Qs::userIsAdmin()) {
            abort(403);
        }

        $q = trim((string) $req->input('q', ''));
        if ($q === '') {
            return response()->json(['results' => []]);
        }

        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
        $limit = 8;
        $results = [];

        // Students
        $students = StudentRecord::query()
            ->join('users', 'users.id', '=', 'student_records.user_id')
            ->where('student_records.grad', 0)
            ->where('users.user_type', 'student')
            ->where(function ($sub) use ($like) {
                $sub->where('users.name', 'like', $like)
                    ->orWhere('users.email', 'like', $like)
                    ->orWhere('users.username', 'like', $like)
                    ->orWhere('student_records.adm_no', 'like', $like);
            })
            ->select('student_records.id', 'users.name', 'student_records.adm_no')
            ->orderBy('users.name')
            ->limit($limit)
            ->get();

        foreach ($students as $s) {
            $results[] = [
                'type' => 'student',
                'type_label' => __('Student'),
                'id' => (int) $s->id,
                'title' => $s->name,
                'subtitle' => $s->adm_no ? __('Admission No.') . ': ' . $s->adm_no : '',
                'url' => route('students.show', Qs::hash($s->id)),
                'icon' => 'icon-user',
            ];
        }

        // Staff / Teachers / Admin users
        $users = User::query()
            ->whereIn('user_type', ['super_admin', 'admin', 'teacher', 'accountant', 'librarian'])
            ->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('username', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            })
            ->select('id', 'name', 'user_type', 'email')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        foreach ($users as $u) {
            $roleLabel = ucwords(str_replace('_', ' ', $u->user_type));
            $results[] = [
                'type' => 'user',
                'type_label' => $roleLabel,
                'id' => (int) $u->id,
                'title' => $u->name,
                'subtitle' => $u->email,
                'url' => route('users.show', Qs::hash($u->id)),
                'icon' => 'icon-user-tie',
            ];
        }

        // Parents
        $parents = User::query()
            ->where('user_type', 'parent')
            ->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('username', 'like', $like);
            })
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        foreach ($parents as $p) {
            $results[] = [
                'type' => 'parent',
                'type_label' => __('Parent'),
                'id' => (int) $p->id,
                'title' => $p->name,
                'subtitle' => $p->email,
                'url' => route('parents.show', Qs::hash($p->id)),
                'icon' => 'icon-user-tie',
            ];
        }

        // Classes
        $classes = MyClass::query()
            ->where('name', 'like', $like)
            ->select('id', 'name')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        foreach ($classes as $c) {
            $results[] = [
                'type' => 'class',
                'type_label' => __('Class'),
                'id' => (int) $c->id,
                'title' => $c->name,
                'subtitle' => __('Manage Class'),
                'url' => route('classes.edit', $c->id),
                'icon' => 'icon-windows2',
            ];
        }

        // Sections
        $sections = Section::query()
            ->where('name', 'like', $like)
            ->select('id', 'name')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        foreach ($sections as $s) {
            $results[] = [
                'type' => 'section',
                'type_label' => __('Section'),
                'id' => (int) $s->id,
                'title' => $s->name,
                'subtitle' => __('Manage Section'),
                'url' => route('sections.edit', $s->id),
                'icon' => 'icon-fence',
            ];
        }

        // Books
        $books = Book::query()
            ->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('author', 'like', $like)
                    ->orWhere('isbn', 'like', $like);
            })
            ->select('id', 'name', 'author', 'available_copies')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        foreach ($books as $b) {
            $results[] = [
                'type' => 'book',
                'type_label' => __('Book'),
                'id' => (int) $b->id,
                'title' => $b->name,
                'subtitle' => __('Available') . ': ' . $b->available_copies,
                'url' => route('books.show', $b->id),
                'icon' => 'icon-book',
            ];
        }

        return response()->json(['results' => array_slice($results, 0, 40)]);
    }

}
