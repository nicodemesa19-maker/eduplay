@extends('layouts.app')
@section('content')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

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
  --cyan: #06B6D4;
  --pink: #EC4899;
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
  --cyan: #06B6D4;
  --pink: #EC4899;
}

.t-page { background: var(--bg); min-height: 100vh; padding: 0 0 40px; }
.t-header { background: var(--surface); border-bottom: 1px solid var(--border); padding: 20px 0; margin-bottom: 24px; }
.t-card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; margin-bottom: 20px; }
.t-card-head { padding: 16px 20px; border-bottom: 1px solid var(--border-light); }
.t-card-body { padding: 20px; }
.t-text { color: var(--ink); }
.t-muted { color: var(--ink-muted); }

.profile-avatar { width: 100px; height: 100px; border-radius: 12px; border: 2px solid var(--accent); object-fit: cover; }
.profile-name { font-size: 24px; font-weight: 700; color: var(--ink); margin: 0; }
.profile-detail { padding: 12px; background: var(--surface-hover); border-radius: 8px; margin-bottom: 12px; }
.profile-label { font-size: 11px; color: var(--ink-muted); font-weight: 600; text-transform: uppercase; }
.profile-value { font-size: 14px; color: var(--ink); font-weight: 600; margin-top: 4px; }

.action-btn { background: var(--accent); border: none; color: #fff; border-radius: 8px; padding: 10px 18px; font-weight: 600; cursor: pointer; transition: all .2s; font-size: 14px; }
.action-btn:hover { background: var(--accent-hover); color: #fff; }
.action-btn-danger { background: var(--danger); }
.action-btn-danger:hover { background: #DC2626; }
.action-btn-warning { background: var(--warning); }
.action-btn-warning:hover { background: #D97706; }

.log-item { padding: 14px; background: var(--surface-hover); border: 1px solid var(--border); border-radius: 8px; margin-bottom: 12px; }
.log-badge { display: inline-block; padding: 4px 10px; background: rgba(6,182,212,.1); border: 1px solid var(--cyan); border-radius: 6px; font-size: 11px; color: var(--cyan); font-weight: 600; }
.log-badge-teacher { background: rgba(236,72,153,.1); border-color: var(--pink); color: var(--pink); }
.log-time { font-size: 13px; color: var(--ink-muted); }

.form-control { background: var(--surface-hover); border: 1px solid var(--border); color: var(--ink); border-radius: 8px; padding: 10px 14px; font-size: 14px; }
.form-control:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(91,124,250,.12); background: var(--surface-hover); color: var(--ink); }
.form-label { color: var(--ink-muted); font-weight: 600; margin-bottom: 6px; font-size: 13px; }
</style>

<div class="t-page">
  <div class="t-header">
    <div class="container">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h1 style="margin:0;font-size:28px;color:var(--accent);">👤 Student Profile</h1>
          <p class="t-muted mb-0" style="font-size:14px;">View and manage student information</p>
        </div>
        <a href="{{ route('teacher.students') }}" class="action-btn">
          <i class="bi bi-arrow-left"></i> Back to Students
        </a>
      </div>
    </div>
  </div>

  <div class="container">

    <div class="row">
      <!-- Left Column - Student Info -->
      <div class="col-lg-8">
        <!-- Basic Info Card -->
        <div class="t-card">
          <div class="t-card-head">
            <h3 class="t-text" style="margin:0;font-size:16px;">📋 Basic Information</h3>
          </div>
          <div class="t-card-body">
            <div class="d-flex align-items-center gap-3 mb-4">
              @if($student->avatar_upload_path)
                <img src="{{ $student->getAvatarUrl() }}" alt="Avatar" class="profile-avatar">
              @else
                <div class="profile-avatar" style="display:flex;align-items:center;justify-content:center;font-size:48px;background:var(--accent);">
                  {{ $student->avatar_character ? $student->getCharacterEmoji() : '🧑‍🎓' }}
                </div>
              @endif
              <div>
                <h2 class="profile-name">{{ $student->first_name }} {{ $student->middle_name }} {{ $student->last_name }}</h2>
                <p class="t-muted mb-0">@{{ $student->username }}</p>
              </div>
            </div>

            <div class="row g-3">
              <div class="col-md-4">
                <div class="profile-detail">
                  <div class="profile-label">Student ID</div>
                  <div class="profile-value">{{ $student->student_id_number ?? 'Not assigned' }}</div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="profile-detail">
                  <div class="profile-label">Grade Level</div>
                  <div class="profile-value">Grade {{ $student->grade_level }}</div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="profile-detail">
                  <div class="profile-label">Nickname</div>
                  <div class="profile-value">{{ $student->nickname ?? 'Not set' }}</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Profile Details Card -->
        <div class="t-card">
          <div class="t-card-head">
            <h3 class="t-text" style="margin:0;font-size:16px;">✨ Profile Details</h3>
          </div>
          <div class="t-card-body">
            <div class="row g-3">
              <div class="col-md-6">
                <div class="profile-detail">
                  <div class="profile-label">Birthdate</div>
                  <div class="profile-value">{{ $student->birthdate ? $student->birthdate->format('M d, Y') : 'Not set' }}</div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="profile-detail">
                  <div class="profile-label">Favorite Math Topic</div>
                  <div class="profile-value">{{ $student->favorite_math_topic ?? 'Not set' }}</div>
                </div>
              </div>
              <div class="col-md-12">
                <div class="profile-detail">
                  <div class="profile-label">Bio / Motto</div>
                  <div class="profile-value">{{ $student->bio ?? 'Not set' }}</div>
                </div>
              </div>
              <div class="col-md-12">
                <div class="profile-detail">
                  <div class="profile-label">Hobbies</div>
                  <div class="profile-value">
                    @if($student->hobbies && count($student->hobbies) > 0)
                      {{ implode(', ', $student->hobbies) }}
                    @else
                      Not set
                    @endif
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="profile-detail">
                  <div class="profile-label">Game Mode Preference</div>
                  <div class="profile-value">{{ $student->game_mode_preference ?? 'Not set' }}</div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="profile-detail">
                  <div class="profile-label">Display Badge</div>
                  <div class="profile-value">{{ $student->display_badge ?? 'Not set' }}</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Recent Changes Card -->
        <div class="t-card">
          <div class="t-card-head">
            <div class="d-flex justify-content-between align-items-center">
              <h3 class="t-text" style="margin:0;font-size:16px;">🕒 Recent Changes</h3>
              <a href="{{ route('teacher.student-profile.changelog', $student->id) }}" class="btn btn-sm action-btn">
                View All
              </a>
            </div>
          </div>
          <div class="t-card-body">
            @if($changeLogs->count() > 0)
              @foreach($changeLogs as $log)
                <div class="log-item">
                  <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="log-badge {{ $log->changed_by_role === 'teacher' ? 'log-badge-teacher' : '' }}">
                      {{ $log->changed_by_role === 'teacher' ? '👨‍🏫 Teacher' : '👤 Student' }}
                    </span>
                    <span class="log-time"><i class="bi bi-clock"></i> {{ $log->getFormattedDate() }}</span>
                  </div>
                  <div class="t-text">
                    <strong>{{ ucfirst(str_replace('_', ' ', $log->field_name)) }}</strong>: 
                    {{ $log->getFormattedOldValue() }} → {{ $log->getFormattedNewValue() }}
                  </div>
                  @if($log->reason)
                    <div class="t-muted mt-2"><em>Reason: {{ $log->reason }}</em></div>
                  @endif
                </div>
              @endforeach
            @else
              <p class="t-muted mb-0">No recent changes</p>
            @endif
          </div>
        </div>
      </div>

      <!-- Right Column - Teacher Actions -->
      <div class="col-lg-4">
        <!-- Username Management Card -->
        <div class="t-card">
          <div class="t-card-head">
            <h3 class="t-text" style="margin:0;font-size:15px;">🎮 Username Management</h3>
          </div>
          <div class="t-card-body">
            <div class="mb-3">
              <div class="profile-label">Current Username</div>
              <div class="profile-value">@{{ $student->username }}</div>
            </div>

            @if($student->original_username)
              <div class="mb-3">
                <div class="profile-label">Original Username</div>
                <div class="profile-value">@{{ $student->original_username }}</div>
              </div>
            @endif

            <div class="mb-3">
              <div class="profile-label">Changes Today</div>
              <div class="profile-value">{{ $student->username_changes_count ?? 0 }} / 3</div>
            </div>

            <!-- Revert Username -->
            @if($student->original_username)
              <button class="action-btn action-btn-warning w-100 mb-2" data-bs-toggle="modal" data-bs-target="#revertUsernameModal">
                <i class="bi bi-arrow-counterclockwise"></i> Revert to Original
              </button>
            @endif

            <!-- Edit Username -->
            <button class="action-btn w-100 mb-2" data-bs-toggle="modal" data-bs-target="#editUsernameModal">
              <i class="bi bi-pencil-fill"></i> Edit Username
            </button>
          </div>
        </div>

        <!-- Field Management Card -->
        <div class="t-card">
          <div class="t-card-head">
            <h3 class="t-text" style="margin:0;font-size:15px;">🛡️ Field Management</h3>
          </div>
          <div class="t-card-body">
            <p class="t-muted" style="font-size:13px;">Clear inappropriate content from profile fields</p>
            
            <button class="action-btn action-btn-danger w-100" data-bs-toggle="modal" data-bs-target="#clearFieldModal">
              <i class="bi bi-trash-fill"></i> Clear a Field
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Revert Username Modal -->
<div class="modal fade" id="revertUsernameModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="background:var(--surface);color:var(--ink);border:1px solid var(--border);">
      <div class="modal-header" style="border-bottom:1px solid var(--border);">
        <h5 class="modal-title" style="font-size:16px;font-weight:600;">Revert Username</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="{{ route('teacher.student-profile.revert-username', $student->id) }}">
        @csrf
        <div class="modal-body">
          <p>This will revert the username to: <strong>@{{ $student->original_username }}</strong></p>
          <div class="mb-3">
            <label class="form-label">Reason (required)</label>
            <textarea name="reason" class="form-control" rows="3" required 
                      placeholder="e.g. Inappropriate username, violates guidelines"></textarea>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid var(--border);">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="font-size:14px;">Cancel</button>
          <button type="submit" class="action-btn action-btn-warning">Revert Username</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Username Modal -->
<div class="modal fade" id="editUsernameModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="background:var(--surface);color:var(--ink);border:1px solid var(--border);">
      <div class="modal-header" style="border-bottom:1px solid var(--border);">
        <h5 class="modal-title" style="font-size:16px;font-weight:600;">Edit Username</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="{{ route('teacher.student-profile.edit-username', $student->id) }}">
        @csrf
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">New Username</label>
            <input type="text" name="username" class="form-control" 
                   value="{{ $student->username }}" required maxlength="255">
          </div>
          <div class="mb-3">
            <label class="form-label">Reason (required)</label>
            <textarea name="reason" class="form-control" rows="3" required 
                      placeholder="e.g. Correcting typo, parent request"></textarea>
          </div>
          <p class="t-muted" style="font-size:13px;">This will reset the student's daily change counter.</p>
        </div>
        <div class="modal-footer" style="border-top:1px solid var(--border);">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="font-size:14px;">Cancel</button>
          <button type="submit" class="action-btn">Update Username</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Clear Field Modal -->
<div class="modal fade" id="clearFieldModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="background:var(--surface);color:var(--ink);border:1px solid var(--border);">
      <div class="modal-header" style="border-bottom:1px solid var(--border);">
        <h5 class="modal-title" style="font-size:16px;font-weight:600;">Clear Field</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="{{ route('teacher.student-profile.clear-field', $student->id) }}">
        @csrf
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Field to Clear</label>
            <select name="field_name" class="form-control" required>
              <option value="">-- Select Field --</option>
              <option value="nickname">Nickname</option>
              <option value="bio">Bio / Motto</option>
              <option value="hobbies">Hobbies</option>
              <option value="display_badge">Display Badge</option>
              <option value="avatar_character">Avatar Character</option>
              <option value="avatar_upload_path">Avatar Upload</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Reason (required)</label>
            <textarea name="reason" class="form-control" rows="3" required 
                      placeholder="e.g. Inappropriate content, violates community guidelines"></textarea>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid var(--border);">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="font-size:14px;">Cancel</button>
          <button type="submit" class="action-btn action-btn-danger">Clear Field</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@endsection
