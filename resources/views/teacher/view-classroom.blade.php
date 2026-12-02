@extends('layouts.app')
@section('content')
<style>
:root {
  --bg: #0B0D13;
  --surface: #11141C;
  --surface-hover: #1A1D27;
  --border: rgba(255,255,255,0.06);
  --border-light: rgba(255,255,255,0.03);
  --ink: #E7EAF0;
  --ink-muted: rgba(231,234,240,0.5);
  --accent: #5B7CFA;
  --accent-hover: #4A6BE9;
  --success: #10B981;
  --warning: #F59E0B;
  --danger: #EF4444;
}
[data-bs-theme="light"] {
  --bg: #F5F7FA;
  --surface: #FFFFFF;
  --surface-hover: #F8F9FB;
  --border: rgba(0,0,0,0.08);
  --border-light: rgba(0,0,0,0.04);
  --ink: #1A1D27;
  --ink-muted: rgba(26,29,39,0.5);
  --accent: #5B7CFA;
  --accent-hover: #4A6BE9;
  --success: #10B981;
  --warning: #F59E0B;
  --danger: #EF4444;
}
.t-page { background: var(--bg); min-height: calc(100vh - 58px); padding: 0 0 40px; transition: background .3s; font-size: 14px; }
.t-header { background: var(--surface); border-bottom: 1px solid var(--border); padding: 20px 0; margin-bottom: 24px; }
.t-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; transition: background .3s, border-color .3s; }
.t-card-head { padding: 16px 20px; border-bottom: 1px solid var(--border-light); }
.t-card-body { padding: 20px; }
.t-text { color: var(--ink); }
.t-muted { color: var(--ink-muted); font-size: 13px; }
.t-table th { font-size: 11px; font-weight: 600; color: var(--ink-muted); text-transform: uppercase; letter-spacing: 0.5px; padding: 12px 20px; border-bottom: 1px solid var(--border); background: transparent; }
.t-table td { padding: 14px 20px; border-bottom: 1px solid var(--border-light); color: var(--ink); font-size: 14px; vertical-align: middle; }
.t-table tr:last-child td { border-bottom: none; }
.t-table tr:hover td { background: var(--surface-hover); }
.btn-outline-t { background: transparent; border: 1px solid var(--border); color: var(--ink); border-radius: 8px; padding: 8px 16px; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all .2s; }
.btn-outline-t:hover { border-color: var(--accent); background: var(--accent); color: white; }
.code-pill { font-family: 'JetBrains Mono', monospace; background: var(--surface-hover); border: 1px solid var(--border); color: var(--accent); border-radius: 6px; padding: 2px 8px; font-size: 12px; font-weight: 500; }
.avatar-sm { width: 32px; height: 32px; border-radius: 8px; background: var(--accent); display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; color: #fff; flex-shrink: 0; }
.lvl-badge { background: rgba(91,124,250,0.1); border: 1px solid rgba(91,124,250,0.2); color: var(--accent); border-radius: 6px; padding: 4px 10px; font-size: 12px; font-weight: 600; }
</style>

<div class="t-page">
  <div class="t-header">
    <div class="container-lg px-4">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
          <a href="{{ route('teacher.dashboard') }}" class="btn-outline-t" style="padding: 6px 14px;">
            <i class="bi bi-arrow-left"></i> Back
          </a>
          <div>
            <div style="font-size:11px;font-weight:600;color:var(--accent);text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;">
              <i class="bi bi-building me-1"></i> Classroom
            </div>
            <h1 style="font-family:'Inter',sans-serif;font-size:28px;font-weight:700;margin:0;" class="t-text">{{ $classroom->name }}</h1>
            <p class="t-muted mt-1">Code: <span class="code-pill">{{ $classroom->class_code }}</span></p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="container-lg px-4">
    <div class="t-card">
      <div class="t-card-head d-flex align-items-center justify-content-between">
        <div>
          <div class="t-text fw-bold" style="font-size:16px;"><i class="bi bi-people-fill me-2" style="color:var(--success);"></i>Students in this Classroom</div>
          <div class="t-muted mt-1">{{ $classroom->students->count() }} enrolled student(s)</div>
        </div>
        <button class="btn-outline-t" data-bs-toggle="modal" data-bs-target="#addStudentsModal">
          <i class="bi bi-person-plus-fill"></i> Add Students
        </button>
      </div>
      <div style="overflow-x:auto;">
        <table class="t-table w-100">
          <thead>
            <tr>
              <th>Student Name (Username)</th>
              <th>ID Number (Password)</th>
              <th>Grade</th>
              <th style="text-align:center;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($classroom->students as $st)
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar-sm">{{ strtoupper(substr($st->name,0,1)) }}</div>
                  <span class="fw-semibold">{{ $st->name }}</span>
                </div>
              </td>
              <td>
                <span class="code-pill">{{ $st->student_id_number ?? '—' }}</span>
              </td>
              <td><span class="lvl-badge">Grade {{ $st->grade_level ?? '—' }}</span></td>
              <td style="text-align:center;">
                <button type="button" class="btn-outline-t" onclick="confirmRemove('{{ $st->id }}', '{{ $st->name }}')" style="padding:6px 12px;font-size:13px;background:transparent;border-color:var(--danger);color:var(--danger);" onmouseover="this.style.background='var(--danger)';this.style.color='white';" onmouseout="this.style.background='transparent';this.style.color='var(--danger)';">
                  <i class="bi bi-person-dash-fill me-1"></i>Remove
                </button>
              </td>
            </tr>
            @empty
            <tr>
              <td colspan="4" class="text-center py-4 t-muted">
                <i class="bi bi-person-dash d-block mb-2" style="font-size:28px;"></i>
                No students enrolled in this classroom yet.
              </td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

{{-- Add Students Modal --}}
<div class="modal fade" id="addStudentsModal" tabindex="-1" aria-labelledby="addStudentsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content" style="background:var(--surface);border:1px solid var(--border);border-radius:12px;">
      <div class="modal-header" style="border-bottom:1px solid var(--border);">
        <h5 class="modal-title t-text fw-bold" id="addStudentsModalLabel">
          <i class="bi bi-person-plus-fill me-2" style="color:var(--success);"></i>Add Students to {{ $classroom->name }}
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter:invert(1);"></button>
      </div>
      <form method="POST" action="{{ route('teacher.add-students-to-classroom', $classroom->id) }}">
        @csrf
        <div class="modal-body" style="padding:24px 28px;">
          <div class="d-flex align-items-start gap-2 p-3 mb-3" style="background:rgba(91,124,250,.1);border:1px solid rgba(91,124,250,.2);border-radius:8px;">
            <i class="bi bi-info-circle-fill" style="color:var(--accent);font-size:18px;flex-shrink:0;margin-top:2px;"></i>
            <span class="t-text" style="font-size:13px;line-height:1.5;">
              Select students to add to this classroom. 
            </span>
          </div>

          @if($availableStudents->count() > 0)
            <div style="max-height:400px;overflow-y:auto;padding-right:8px;">
              @foreach($availableStudents as $student)
                <label class="d-flex align-items-center gap-3 w-100" for="student{{ $student->id }}" style="padding:14px 16px;border:1px solid var(--border-light);border-radius:8px;margin-bottom:10px;transition:all .2s;cursor:pointer;" onmouseover="this.style.borderColor='var(--accent)'" onmouseout="this.style.borderColor='var(--border-light)'">
                  <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" id="student{{ $student->id }}" style="width:20px;height:20px;cursor:pointer;flex-shrink:0;margin:0;">
                  <div class="avatar-sm" style="width:40px;height:40px;font-size:16px;">{{ strtoupper(substr($student->name,0,1)) }}</div>
                  <div class="flex-grow-1" style="min-width:0;">
                    <div class="t-text fw-semibold" style="font-size:15px;margin-bottom:4px;">{{ $student->name }}</div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                      <span class="t-muted" style="font-size:13px;">
                        <i class="bi bi-person-badge me-1"></i>{{ $student->username }}
                      </span>
                      <span class="lvl-badge" style="font-size:11px;padding:3px 8px;">Grade {{ $student->grade_level }}</span>
                    </div>
                  </div>
                </label>
              @endforeach
            </div>
            
            <div class="mt-3 p-3" style="background:var(--surface-hover);border-radius:8px;border:1px solid var(--border);">
              <label for="selectAll" class="d-flex align-items-center gap-3" style="cursor:pointer;margin:0;">
                <input type="checkbox" id="selectAll" onclick="toggleSelectAll()" style="width:20px;height:20px;cursor:pointer;flex-shrink:0;margin:0;">
               
                <span class="t-text fw-semibold" style="font-size:14px;">Select All Students ({{ $availableStudents->count() }})</span>
              </label>
            </div>
          @else
            <div class="text-center py-4">
              <i class="bi bi-inbox" style="font-size:48px;color:var(--ink-muted);"></i>
              <p class="t-muted mt-2 mb-0">All your students are already in this classroom or you haven't created any students yet.</p>
            </div>
          @endif
        </div>
        <div class="modal-footer" style="border-top:1px solid var(--border);padding:20px 28px;gap:12px;">
          <button type="button" class="btn-outline-t" data-bs-dismiss="modal" style="padding:10px 20px;">
            <i class="bi bi-x-lg me-1"></i> Cancel
          </button>
          @if($availableStudents->count() > 0)
            <button type="submit" class="btn-outline-t" style="background:var(--accent);color:white;border-color:var(--accent);padding:10px 24px;">
              <i class="bi bi-check-lg me-1"></i> Add Selected Students
            </button>
          @endif
        </div>
      </form>
    </div>
  </div>
</div>

{{-- Remove Student Confirmation Modal --}}
<div class="modal fade" id="removeStudentModal" tabindex="-1" aria-labelledby="removeStudentModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="background:linear-gradient(135deg,#EF4444 0%,#DC2626 100%);border:none;border-radius:16px;box-shadow:0 10px 40px rgba(239,68,68,0.3);">
      <div class="modal-header" style="border:none;padding:24px 24px 16px;">
        <h5 class="modal-title fw-bold" style="color:white;font-size:18px;" id="removeStudentModalLabel">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>Remove Student from Classroom?
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" style="color:rgba(255,255,255,0.9);padding:16px 24px 24px;">
        <p class="mb-0">Are you sure you want to remove <strong id="studentNameToRemove" style="color:white;"></strong> from this classroom?</p>
        <p class="mb-0 mt-2" style="font-size:13px;color:rgba(255,255,255,0.7);">The student will not be deleted, only removed from this classroom. They can be added back later.</p>
      </div>
      <div class="modal-footer" style="border:none;padding:0 24px 24px;gap:10px;">
        <button type="button" class="btn" data-bs-dismiss="modal" style="background:rgba(255,255,255,0.2);color:white;border:none;padding:10px 20px;border-radius:8px;font-weight:600;">
          Cancel
        </button>
        <form method="POST" id="removeStudentForm" style="margin:0;">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn" style="background:white;color:#DC2626;border:none;padding:10px 24px;border-radius:8px;font-weight:600;">
            <i class="bi bi-person-dash-fill me-1"></i>Remove Student
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function toggleSelectAll() {
  const selectAll = document.getElementById('selectAll');
  const checkboxes = document.querySelectorAll('input[name="student_ids[]"]');
  checkboxes.forEach(checkbox => {
    checkbox.checked = selectAll.checked;
  });
}

function confirmRemove(studentId, studentName) {
  document.getElementById('studentNameToRemove').textContent = studentName;
  document.getElementById('removeStudentForm').action = '/teacher/classroom/{{ $classroom->id }}/remove-student/' + studentId;
  new bootstrap.Modal(document.getElementById('removeStudentModal')).show();
}
</script>

@endsection
