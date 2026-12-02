@extends('layouts.app')
@section('content')
<style>
/* Professional Theme - Matching Teacher Dashboard */
:root {
  --nav-h: 58px;
  --bg: #0B0D13;
  --surface: #11141C;
  --surface-2: #161A24;
  --surface-3: #1C2130;
  --line: #232938;
  --line-soft: #1A1F2B;
  --ink: #E7EAF0;
  --ink-2: #99A2B4;
  --ink-3: #626C80;
  --accent: #5B7CFA;
  --accent-wash: rgba(91,124,250,.12);
  --good: #2BB99B;
  --r: 10px;
}
[data-bs-theme="light"] {
  --bg: #F6F7F9;
  --surface: #FFFFFF;
  --surface-2: #FFFFFF;
  --surface-3: #F2F4F7;
  --line: #E3E6EC;
  --line-soft: #EDEFF3;
  --ink: #12151D;
  --ink-2: #5A6577;
  --ink-3: #8A93A4;
  --accent: #3D5BDB;
  --accent-wash: rgba(61,91,219,.08);
  --good: #12917A;
}
.t-page { background: var(--bg); min-height: calc(100vh - 58px); padding: 0 0 60px; transition: background .3s; font-size: 14px; }

/* Masthead - Matching Dashboard */
.mast { border-bottom: 1px solid var(--line); background: var(--surface); }
.mast-in { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; flex-wrap: wrap; padding: 20px 0 0; }
.mast h1 { font-size: 20px; font-weight: 650; margin: 0; }
.mast p { color: var(--ink-2); margin: 4px 0 0; font-size: 13px; max-width: 64ch; }
.who { display: inline-flex; align-items: center; gap: 7px; font-size: 12.5px; font-weight: 600; color: var(--ink-2); border: 1px solid var(--line); border-radius: 99px; padding: 5px 12px; }
.who .dot { width: 6px; height: 6px; border-radius: 50%; background: var(--good); }

.tabs { display: flex; gap: 2px; margin-top: 16px; overflow-x: auto; scrollbar-width: none; }
.tabs::-webkit-scrollbar { display: none; }
.tab { position: relative; padding: 10px 14px; font-size: 13px; font-weight: 550; color: var(--ink-2); text-decoration: none; white-space: nowrap; display: inline-flex; align-items: center; gap: 7px; border-bottom: 2px solid transparent; }
.tab:hover { color: var(--ink); }
.tab.active { color: var(--ink); border-bottom-color: var(--accent); }
.tab .bi { font-size: 13px; opacity: .8; }

/* Control bar - for filters */
.ctl { background: var(--bg); border-bottom: 1px solid var(--line); padding: 12px 0; margin-bottom: 20px; }
.ctl-in { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.ctl-group { display: flex; align-items: center; gap: 7px; }
.lab { font-size: 12px; color: var(--ink-3); font-weight: 550; margin-right: 4px; }

.inp {
  appearance: none; background: var(--surface); border: 1px solid var(--line);
  color: var(--ink); border-radius: 8px; padding: 6px 10px; font-size: 13px; font-weight: 500;
  outline: none; transition: border-color .12s, box-shadow .12s; min-height: 32px;
}
select.inp { padding-right: 26px; background-image: linear-gradient(45deg, transparent 50%, var(--ink-3) 50%), linear-gradient(135deg, var(--ink-3) 50%, transparent 50%); background-position: right 12px center, right 7px center; background-size: 5px 5px, 5px 5px; background-repeat: no-repeat; }
.inp:hover { border-color: var(--ink-3); }
.inp:focus-visible { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-wash); }
.inp::placeholder { color: var(--ink-3); }

.btn-sm { padding: 6px 12px; font-size: 13px; font-weight: 550; border-radius: 8px; cursor: pointer; transition: all .15s; border: none; }
.btn-accent { background: var(--accent); color: white; }
.btn-accent:hover { background: var(--accent); opacity: 0.9; color: white; }
.btn-outline { background: transparent; border: 1px solid var(--line); color: var(--ink-2); }
.btn-outline:hover { border-color: var(--accent); color: var(--accent); }

.btn-action { border-radius: 8px; padding: 7px 14px; font-size: 12px; font-weight: 600; cursor: pointer; transition: background .15s, border-color .15s; display: inline-flex; align-items: center; gap: 4px; }
.btn-action:hover { filter: brightness(1.1); }
.t-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r); overflow: hidden; transition: background .3s, border-color .3s; margin-bottom: 20px; }
.t-card-head { padding: 16px 20px; border-bottom: 1px solid var(--line-soft); }
.t-card-body { padding: 20px; }
.t-input { background: var(--surface-2); border: 1px solid var(--line); border-radius: 8px; color: var(--ink); padding: 10px 14px; font-size: 13px; width: 100%; outline: none; transition: border-color .2s, box-shadow .2s; }
.t-input::placeholder { color: var(--ink-3); }
.t-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-wash); }
.t-input option { background-color: var(--surface); color: var(--ink); }
.t-label { font-size: 11px; font-weight: 600; color: var(--ink-3); text-transform: uppercase; letter-spacing: .5px; display: block; margin-bottom: 6px; }
.t-text { color: var(--ink); }
.t-muted { color: var(--ink-2); font-size: 13px; }
.t-table th { font-size: 11px; font-weight: 600; color: var(--ink-3); text-transform: uppercase; letter-spacing: .5px; padding: 12px 16px; border-bottom: 1px solid var(--line); background: transparent; }
.t-table td { padding: 14px 16px; border-bottom: 1px solid var(--line-soft); color: var(--ink); font-size: 13px; vertical-align: middle; }
.t-table tr:last-child td { border-bottom: none; }
.t-table tr:hover td { background: var(--surface-3); }

.btn-primary-t { background: var(--accent); border: none; color: white; border-radius: 8px; padding: 8px 16px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .15s; }
.btn-primary-t:hover { opacity: 0.9; }
.btn-green-t { background: var(--good); border: none; color: white; border-radius: 8px; padding: 8px 16px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .15s; width: 100%; }
.btn-green-t:hover { opacity: 0.9; }
.btn-outline-t { background: transparent; border: 1px solid var(--line); color: var(--ink-2); border-radius: 8px; padding: 8px 16px; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all .15s; }
.btn-outline-t:hover { border-color: var(--accent); color: var(--accent); }
.code-pill { font-family: 'JetBrains Mono', monospace; background: rgba(91,124,250,.1); border: 1px solid rgba(91,124,250,.2); color: var(--accent); border-radius: 6px; padding: 2px 8px; font-size: 12px; font-weight: 500; }
.avatar-sm { width: 32px; height: 32px; border-radius: 8px; background: var(--accent); display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; color: white; flex-shrink: 0; }
.lvl-badge { background: rgba(91,124,250,.1); border: 1px solid rgba(91,124,250,.2); color: var(--accent); border-radius: 6px; padding: 4px 10px; font-size: 12px; font-weight: 600; }

/* Modal styles */
.modal-backdrop.show { opacity: 0.6; }
.modal-content { background: var(--surface) !important; color: var(--ink); border: 1px solid var(--line); }
.modal-header { border-bottom: 1px solid var(--line); }
.modal-footer { border-top: 1px solid var(--line); }

</style>

<div class="t-page">
  {{-- Masthead - Matching Dashboard --}}
  <div class="mast">
    <div class="container-lg px-4">
      <div class="mast-in">
        <div>
          <h1>Student Management</h1>
          <p>Create and manage student login credentials</p>
        </div>
        <span class="who">
          <span class="dot"></span>
          {{ Auth::user()->name }}
        </span>
      </div>
      {{-- Navigation Tabs --}}
      <div class="tabs">
        <a href="{{ route('teacher.dashboard') }}" class="tab">
          <i class="bi bi-house-fill"></i> Dashboard
        </a>
        <a href="{{ route('teacher.classrooms') }}" class="tab">
          <i class="bi bi-building"></i> Classrooms
        </a>
        <a href="{{ route('teacher.students') }}" class="tab active">
          <i class="bi bi-people-fill"></i> Students
        </a>
        <a href="{{ route('teacher.profile.show') }}" class="tab">
          <i class="bi bi-person-circle"></i> Profile
        </a>
        <a href="{{ route('teacher.export-progress') }}" class="tab">
          <i class="bi bi-download"></i> Export Data
        </a>
      </div>
    </div>
  </div>

  <div class="container-lg px-4" style="margin-top: 24px;">
    
    <div class="container-lg px-4">
    {{-- Center container for cards --}}
    <div style="max-width:1400px;margin:0 auto;">

    {{-- Add New Student --}}
    <div class="t-card" style="margin-bottom: 32px;">
      <div class="t-card-head d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
          <div class="t-text fw-bold" style="font-size:15px;">
            <i class="bi bi-person-plus-fill me-2" style="color:var(--good);"></i>Add New Student
          </div>
          <div class="t-muted mt-1" style="font-size:12px;">Create login credentials for a new student</div>
        </div>
        <button class="btn-primary-t" type="button" data-bs-toggle="collapse" data-bs-target="#createStudentFormWrap">
          <i class="bi bi-person-plus-fill me-1"></i> New Student
        </button>
      </div>

      {{-- Add Student Form (Collapsible) --}}
      <div class="collapse {{ $errors->has('first_name') || $errors->has('last_name') || $errors->has('username') || $errors->has('student_id_number') ? 'show' : '' }}" id="createStudentFormWrap">
        <div class="p-4" style="background:var(--surface-2);border-top:1px solid var(--line-soft);">
          <form method="POST" action="{{ route('teacher.create-student') }}">
            @csrf
            
            {{-- Row 1: Personal Information --}}
            <div class="mb-2" style="color:var(--ink-3);font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">
              <i class="bi bi-person-circle me-1"></i> Personal Information
            </div>
            <div class="row g-3 mb-4">
              <div class="col-md-4">
                <label class="t-label">First Name</label>
                <input type="text" name="first_name" value="{{ old('first_name') }}" placeholder="e.g. Juan" required class="t-input">
                @error('first_name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-4">
                <label class="t-label">Middle Name</label>
                <input type="text" name="middle_name" value="{{ old('middle_name') }}" placeholder="Optional" class="t-input">
                @error('middle_name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-4">
                <label class="t-label">Last Name</label>
                <input type="text" name="last_name" value="{{ old('last_name') }}" placeholder="e.g. Dela Cruz" required class="t-input">
                @error('last_name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
            </div>
            
            {{-- Row 2: Login Credentials --}}
            <div class="mb-2" style="color:var(--ink-3);font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">
              <i class="bi bi-key-fill me-1"></i> Login Credentials
            </div>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="t-label">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" placeholder="e.g. Juan Dela Cruz or jdelacruz" required class="t-input">
                @error('username')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                <small class="t-muted" style="font-size:0.8rem;display:block;margin-top:4px;">
                  <i class="bi bi-info-circle me-1"></i>Used for logging in. Can contain spaces.
                </small>
              </div>
              <div class="col-md-6">
                <label class="t-label">Student ID Number (Password)</label>
                <input type="text" name="student_id_number" value="{{ old('student_id_number') }}" placeholder="e.g. 2024-001" required class="t-input">
                @error('student_id_number')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                <small class="t-muted" style="font-size:0.8rem;display:block;margin-top:4px;">
                  <i class="bi bi-info-circle me-1"></i>This will be the student's password
                </small>
              </div>
            </div>
            
            {{-- Row 3: Academic Information --}}
            <div class="mb-2" style="color:var(--ink-3);font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">
              <i class="bi bi-mortarboard-fill me-1"></i> Academic Information
            </div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="t-label">Grade Level</label>
                <select name="grade_level" class="t-input" required>
                  <option value="4" {{ old('grade_level') == 4 ? 'selected' : '' }}>Grade 4</option>
                  <option value="5" {{ old('grade_level') == 5 ? 'selected' : '' }}>Grade 5</option>
                  <option value="6" {{ old('grade_level') == 6 ? 'selected' : '' }}>Grade 6</option>
                </select>
              </div>
              <div class="col-md-5">
                <label class="t-label">Assign to Classroom</label>
                <select name="classroom_id" class="t-input">
                  <option value="">No Classroom</option>
                  @foreach($classrooms as $c)
                    <option value="{{ $c->id }}" {{ old('classroom_id') == $c->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->class_code }})</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn-green-t" style="width:100%;padding:11px;">
                  <i class="bi bi-check-circle-fill me-1"></i> Save Student
                </button>
              </div>
            </div>
            
          </form>
        </div>
      </div>
    </div>

    {{-- All Students List with Integrated Filters --}}
    <div class="t-card">
      <div class="t-card-head">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
          <div>
            <div class="t-text fw-bold" style="font-size:15px;">
              All Students <span class="t-muted" style="font-size:12px;font-weight:400;">({{ $students->count() }} total)</span>
            </div>
            <div class="t-muted mt-1" style="font-size:12px;">Manage student accounts and credentials</div>
          </div>
        </div>
        
        {{-- Integrated Filter Controls --}}
        <div class="d-flex align-items-center gap-2 flex-wrap" style="padding-top:12px;border-top:1px solid var(--line-soft);">
          <div class="d-flex align-items-center gap-2">
            <label class="lab">Grade:</label>
            <select id="filterGrade" class="inp">
              <option value="">All</option>
              <option value="4">4</option>
              <option value="5">5</option>
              <option value="6">6</option>
            </select>
          </div>
          
          <div class="d-flex align-items-center gap-2">
            <label class="lab">Classroom:</label>
            <select id="filterClassroom" class="inp" style="min-width:150px;">
              <option value="">All Classrooms</option>
              @foreach($classrooms as $classroom)
                <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
              @endforeach
            </select>
          </div>
          
          <div class="d-flex align-items-center gap-2" style="flex: 1; min-width: 200px;">
            <label class="lab">Search:</label>
            <input type="text" id="filterName" class="inp" placeholder="Type student name..." style="width: 100%;">
          </div>
          
          <button onclick="applyFilters()" class="btn-sm btn-accent">
            <i class="bi bi-check2 me-1"></i>Apply
          </button>
          <button onclick="resetFilters()" class="btn-sm btn-outline">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
          </button>
          
          <span id="filterStatus" class="ms-2" style="font-size:12px;color:var(--ink-3);"></span>
        </div>
      </div>

      {{-- Student List Table --}}
      <div style="overflow-x:auto;">
        <table class="t-table w-100" id="studentsTable">
          <thead>
            <tr>
              <th>Student Name</th>
              <th>ID Number (Password)</th>
              <th>Grade</th>
              <th>Classroom</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody id="studentsTableBody">
            @forelse($students as $st)
            <tr class="student-row" 
                data-grade="{{ $st->grade_level }}" 
                data-classroom="{{ $st->classrooms->first()->id ?? '' }}" 
                data-name="{{ $st->name }}">
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar-sm">{{ strtoupper(substr($st->name,0,1)) }}</div>
                  <span class="fw-semibold student-name" style="font-size:13px;">{{ $st->name }}</span>
                </div>
              </td>
              <td>
                <span class="code-pill">{{ $st->student_id_number ?? '—' }}</span>
              </td>
              <td><span class="lvl-badge">Grade {{ $st->grade_level ?? '—' }}</span></td>
              <td>
                @foreach($st->classrooms as $cr)
                  <span style="background:rgba(91,124,250,.1);border:1px solid rgba(91,124,250,.2);color:var(--accent);border-radius:6px;padding:3px 8px;font-size:12px;margin-right:4px;font-weight:500;">
                    {{ $cr->name }}
                  </span>
                @endforeach
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-2">
                  <button class="btn-action" style="background:var(--accent-wash);border:1px solid rgba(91,124,250,.2);color:var(--accent);" onclick="openUpdateModal({{ $st->id }}, '{{ $st->first_name }}', '{{ $st->middle_name }}', '{{ $st->last_name }}', '{{ $st->username }}', '{{ $st->student_id_number }}', {{ $st->grade_level }}, {{ $st->classrooms->first()->id ?? 'null' }})">
                    <i class="bi bi-pencil-fill"></i> Edit
                  </button>
                  <button type="button" class="btn-action" style="background:rgba(217,154,61,.12);border:1px solid rgba(217,154,61,.28);color:#d99a3d;" onclick="confirmResetPassword('{{ $st->name }}', {{ $st->id }})">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset PW
                  </button>
                  <button type="button" class="btn-action" style="background:rgba(234,179,8,.12);border:1px solid rgba(234,179,8,.28);color:#eab308;" onclick="confirmDeactivateStudent('{{ $st->name }}', {{ $st->id }}, {{ $st->is_active ? 'true' : 'false' }})">
                    <i class="bi bi-{{ $st->is_active ? 'slash-circle' : 'check-circle' }}-fill"></i> {{ $st->is_active ? 'Deactivate' : 'Activate' }}
                  </button>
                  <button class="btn-action" style="background:rgba(147,112,219,.12);border:1px solid rgba(147,112,219,.28);color:#9370db;" onclick="confirmArchiveStudent('{{ $st->name }}', {{ $st->id }})">
                    <i class="bi bi-archive-fill"></i> Archive
                  </button>
                  <form id="reset-{{ $st->id }}" action="{{ route('teacher.reset-student-password', $st->id) }}" method="POST" style="display:none;">
                    @csrf
                  </form>
                  <form id="deactivate-{{ $st->id }}" action="{{ route('teacher.toggle-student-status', $st->id) }}" method="POST" style="display:none;">
                    @csrf
                  </form>
                  <form id="archive-{{ $st->id }}" action="{{ route('teacher.archive-student', $st->id) }}" method="POST" style="display:none;">
                    @csrf
                  </form>
                </div>
              </td>
            </tr>
            @empty
            <tr>
              <td colspan="5" class="text-center py-4 t-muted">
                <i class="bi bi-person-dash d-block mb-2" style="font-size:28px;"></i>
                No students found. Create one above to get started!
              </td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    </div>{{-- End center container --}}
  </div>{{-- End container-lg --}}
</div>

{{-- Update Student Modal --}}
<div class="modal fade" id="updateStudentModal" tabindex="-1" aria-labelledby="updateStudentModalLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content" style="border:2px solid var(--card-border);border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,0.5);">
      <div class="modal-header" style="border-bottom:1px solid var(--card-border2);">
        <h5 class="modal-title t-text fw-bold" id="updateStudentModalLabel">
          <i class="bi bi-pencil-square me-2" style="color:#3b82f6;"></i>Update Student Information
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter:invert(1);"></button>
      </div>
      <form method="POST" id="updateStudentForm" action="">
        @csrf
        @method('PUT')
        <div class="modal-body" style="padding:24px;">
          <div class="row g-3">
            <div class="col-md-3">
              <label class="t-label">First Name</label>
              <input type="text" name="first_name" id="update_first_name" required class="t-input">
            </div>
            <div class="col-md-3">
              <label class="t-label">Middle Name</label>
              <input type="text" name="middle_name" id="update_middle_name" class="t-input">
            </div>
            <div class="col-md-3">
              <label class="t-label">Last Name</label>
              <input type="text" name="last_name" id="update_last_name" required class="t-input">
            </div>
            <div class="col-md-3">
              <label class="t-label">Username</label>
              <input type="text" name="username" id="update_username" required class="t-input">
            </div>
            <div class="col-md-6">
              <label class="t-label">Student ID Number</label>
              <input type="text" name="student_id_number" id="update_student_id_number" required class="t-input">
              <small class="t-muted" style="font-size:0.85rem;">This is also used as the student's password</small>
            </div>
            <div class="col-md-6">
              <label class="t-label">Grade Level</label>
              <select name="grade_level" id="update_grade_level" class="t-input" required>
                <option value="4">Grade 4</option>
                <option value="5">Grade 5</option>
                <option value="6">Grade 6</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid var(--card-border2);padding:16px 24px;">
          <button type="button" class="btn-outline-t" data-bs-dismiss="modal" style="padding:8px 16px;">
            <i class="bi bi-x-lg me-1"></i>Cancel
          </button>
          <button type="submit" class="btn-primary-t" style="padding:8px 20px;">
            <i class="bi bi-check-lg me-1"></i>Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Open update modal and populate with student data
function openUpdateModal(studentId, firstName, middleName, lastName, username, studentIdNumber, gradeLevel) {
    // Set the form action URL
    const form = document.getElementById('updateStudentForm');
    form.action = '{{ route("teacher.update-student", ":id") }}'.replace(':id', studentId);
    
    // Populate the form fields
    document.getElementById('update_first_name').value = firstName || '';
    document.getElementById('update_middle_name').value = middleName || '';
    document.getElementById('update_last_name').value = lastName || '';
    document.getElementById('update_username').value = username || '';
    document.getElementById('update_student_id_number').value = studentIdNumber || '';
    document.getElementById('update_grade_level').value = gradeLevel || 1;
    
    // Show the modal
    const modal = new bootstrap.Modal(document.getElementById('updateStudentModal'));
    modal.show();
}

// Filter functionality
function applyFilters() {
  const grade = document.getElementById('filterGrade').value;
  const classroom = document.getElementById('filterClassroom').value;
  const name = document.getElementById('filterName').value.toLowerCase();
  
  const rows = document.querySelectorAll('#studentsTableBody tr');
  let visibleCount = 0;
  
  rows.forEach(row => {
    const rowGrade = row.dataset.grade;
    const rowClassroom = row.dataset.classroom;
    const rowName = row.dataset.name.toLowerCase();
    
    const gradeMatch = !grade || rowGrade === grade;
    const classroomMatch = !classroom || rowClassroom === classroom;
    const nameMatch = !name || rowName.includes(name);
    
    if (gradeMatch && classroomMatch && nameMatch) {
      row.style.display = '';
      visibleCount++;
    } else {
      row.style.display = 'none';
    }
  });
  
  const statusEl = document.getElementById('filterStatus');
  if (statusEl) {
    statusEl.textContent = `Showing ${visibleCount} of ${rows.length} students`;
    statusEl.style.color = visibleCount > 0 ? 'var(--text)' : 'var(--text-muted)';
  }
}

function resetFilters() {
  document.getElementById('filterGrade').value = '';
  document.getElementById('filterClassroom').value = '';
  document.getElementById('filterName').value = '';
  
  const rows = document.querySelectorAll('#studentsTableBody tr');
  rows.forEach(row => row.style.display = '');
  
  const statusEl = document.getElementById('filterStatus');
  if (statusEl) {
    statusEl.textContent = `Showing all ${rows.length} students`;
  }
}

// Auto-filter on name input
const filterNameInput = document.getElementById('filterName');
if (filterNameInput) {
  filterNameInput.addEventListener('input', function() {
    if (this.value.length >= 2 || this.value.length === 0) {
      applyFilters();
    }
  });
}
</script>

{{-- Confirmation Modal - Use functions from layouts/app.blade.php --}}
<script>
// Action handlers for student management
// Note: confirmAction, showConfirmModal, closeConfirmModal are defined in layouts/app.blade.php

async function confirmDeleteStudent(name, id) {
  const result = await confirmAction(`Delete student account for ${name}?`, 'Delete Student');
  if (result) {
    document.getElementById('delete-' + id).submit();
  }
}

async function confirmResetPassword(name, id) {
  const result = await confirmAction(`Reset password for ${name} back to their ID number?`, 'Reset Password');
  if (result) {
    document.getElementById('reset-' + id).submit();
  }
}

async function confirmDeactivateStudent(name, id, isActive) {
  const action = isActive ? 'Deactivate' : 'Activate';
  const message = isActive 
    ? `Deactivate ${name}'s account? They won't be able to log in until reactivated.`
    : `Activate ${name}'s account? They will be able to log in again.`;
  
  const result = await confirmAction(message, action + ' Student');
  if (result) {
    document.getElementById('deactivate-' + id).submit();
  }
}

async function confirmArchiveStudent(name, id) {
  const result = await confirmAction(`Archive ${name}'s account? They will be moved to archived students and can be restored later.`, 'Archive Student');
  if (result) {
    document.getElementById('archive-' + id).submit();
  }
}
</script>

@endsection
