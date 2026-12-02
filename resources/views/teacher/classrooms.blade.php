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

.t-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r); overflow: hidden; transition: background .3s, border-color .3s; margin-bottom: 20px; }
.t-card-head { padding: 16px 20px; border-bottom: 1px solid var(--line-soft); }
.t-card-body { padding: 20px; }
.t-input { background: var(--surface-2); border: 1px solid var(--line); border-radius: 8px; color: var(--ink); padding: 10px 14px; font-size: 14px; width: 100%; outline: none; transition: border-color .2s, box-shadow .2s; }
.t-input::placeholder { color: var(--ink-3); }
.t-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-wash); }
.t-input option { background-color: var(--surface); color: var(--ink); }
.t-label { font-size: 11px; font-weight: 600; color: var(--ink-3); text-transform: uppercase; letter-spacing: .5px; display: block; margin-bottom: 6px; }
.t-text { color: var(--ink); }
.t-muted { color: var(--ink-2); font-size: 13px; }
.t-divider { border-top: 1px solid var(--line-soft); }
.btn-primary-t { background: var(--accent); border: none; color: #fff; border-radius: 8px; padding: 9px 18px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .2s; }
.btn-primary-t:hover { filter: brightness(1.1); }
.btn-outline-t { background: var(--surface-2); border: 1px solid var(--line); color: var(--ink); border-radius: 8px; padding: 9px 18px; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all .2s; }
.btn-outline-t:hover { background: var(--surface-3); color: var(--ink); }
.btn-danger-t { background: #E0616E; border: none; color: #fff; border-radius: 8px; padding: 7px 14px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all .2s; }
.btn-danger-t:hover { filter: brightness(1.1); }
.code-pill { font-family: monospace; background: var(--accent-wash); border: 1px solid var(--accent); color: var(--accent); border-radius: 6px; padding: 2px 8px; font-size: 12px; }
.classroom-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r); padding: 20px; transition: all .2s; }
.classroom-card:hover { border-color: var(--accent); transform: translateY(-1px); }
.classroom-icon { width: 48px; height: 48px; border-radius: 8px; background: var(--accent); display: flex; align-items: center; justify-content: center; font-size: 24px; }
.student-count { background: rgba(43,185,155,.1); border: 1px solid var(--good); color: var(--good); border-radius: 6px; padding: 4px 10px; font-size: 12px; font-weight: 600; }
</style>

<div class="t-page">
  {{-- Masthead - Matching Dashboard --}}
  <div class="mast">
    <div class="container-lg px-4">
      <div class="mast-in">
        <div>
          <h1>Classroom Management</h1>
          <p>Create and manage your virtual classrooms</p>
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
        <a href="{{ route('teacher.classrooms') }}" class="tab active">
          <i class="bi bi-building"></i> Classrooms
        </a>
        <a href="{{ route('teacher.students') }}" class="tab">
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

    {{-- Create New Classroom --}}
    <div class="t-card" style="margin-bottom: 32px;">
      <div class="t-card-head">
        <div class="t-text fw-bold" style="font-size:15px;">
          <i class="bi bi-plus-circle-fill me-2" style="color:var(--good);"></i>Create New Classroom
        </div>
        <div class="t-muted mt-1" style="font-size:12px;">Set up a new virtual classroom with a unique code</div>
      </div>
      <div class="t-card-body">
        <form method="POST" action="{{ route('teacher.create-classroom') }}">
          @csrf
          <div class="row g-3">
            <div class="col-md-6">
              <label class="t-label">Classroom Name</label>
              <input type="text" name="name" placeholder="e.g. Math Grade 4 - Section A" required class="t-input" value="{{ old('name') }}">
              @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
              <label class="t-label">Description (Optional)</label>
              <input type="text" name="description" placeholder="e.g. Morning class, Room 201" class="t-input" value="{{ old('description') }}">
            </div>
            <div class="col-12">
              <button type="submit" class="btn-primary-t">
                <i class="bi bi-plus-lg me-1"></i>Create Classroom
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    {{-- Classrooms Grid --}}
    <div class="mb-3">
      <h3 class="t-text mb-3" style="font-size:1.4rem;font-weight:700;">
        Your Classrooms <span class="t-muted" style="font-size:1.1rem;font-weight:400;">({{ $classrooms->count() }} total)</span>
      </h3>
    </div>

    @if($classrooms->isEmpty())
    <div class="t-card">
      <div class="t-card-body text-center py-5">
        <i class="bi bi-building" style="font-size:4rem;color:var(--text-muted);"></i>
        <h4 class="t-text mt-3 mb-2">No Classrooms Yet</h4>
        <p class="t-muted mb-0">Create your first classroom using the form above.</p>
      </div>
    </div>
    @else
    <div class="row g-4">
      @foreach($classrooms as $class)
      <div class="col-md-6 col-lg-4">
        <div class="classroom-card">
          <div class="d-flex align-items-start gap-3 mb-3">
            <div class="classroom-icon">
              🏫
            </div>
            <div class="flex-grow-1">
              <h4 class="t-text mb-1" style="font-size:1.3rem;font-weight:700;">{{ $class->name }}</h4>
              @if($class->description)
              <p class="t-muted mb-2" style="font-size:0.95rem;">{{ $class->description }}</p>
              @endif
              <div class="d-flex align-items-center gap-2 mb-2">
                <span class="t-muted" style="font-size:0.9rem;">Class Code:</span>
                <span class="code-pill">{{ $class->class_code }}</span>
              </div>
            </div>
          </div>

          <div class="t-divider mb-3"></div>

          <div class="d-flex align-items-center justify-content-between">
            <span class="student-count">
              <i class="bi bi-people-fill me-1"></i>
              {{ $class->students->count() }} student{{ $class->students->count() != 1 ? 's' : '' }}
            </span>
            <div class="d-flex gap-2">
              <a href="{{ route('teacher.classroom.show', $class->id) }}" class="btn-outline-t" style="padding:6px 12px;font-size:1rem;">
                <i class="bi bi-eye"></i> View
              </a>
              <form method="POST" action="{{ route('teacher.delete-classroom', $class->id) }}" onsubmit="event.preventDefault(); confirmAction('Delete classroom \'{{ $class->name }}\'? All student enrollments will be removed.', 'Delete Classroom').then(result => { if(result) this.submit(); });" class="d-inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger-t" style="padding:6px 12px;">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
      @endforeach
    </div>
    @endif

    {{-- Classroom Aid Game --}}
    <div class="mb-3 mt-5">
      <h3 class="t-text mb-3" style="font-size:1.4rem;font-weight:700;">
        Classroom Aid
      </h3>
    </div>

    <div class="row g-4">
      <div class="col-md-6 col-lg-4">
        <div class="arcade-card">
          <div class="arcade-content">
            <div class="d-flex align-items-start gap-3 mb-3">
              <div class="arcade-icon">
                <div class="arcade-icon-glow"></div>
                🎓
              </div>
              <div class="flex-grow-1">
                <h4 class="arcade-title">JEOPARDY</h4>
                <p class="arcade-subtitle">⚡ GAME SHOW QUIZ ⚡</p>
                <p class="arcade-desc">Interactive quiz board for classroom activities</p>
              </div>
            </div>

            <div class="arcade-divider">
              <span class="arcade-divider-dot">●</span>
              <span class="arcade-divider-dot">●</span>
              <span class="arcade-divider-dot">●</span>
            </div>

            <div class="d-flex gap-2">
              <a href="{{ route('teacher.jeopardy.play') }}" class="arcade-btn arcade-btn-play">
                <span class="arcade-btn-icon">▶</span> PLAY
              </a>
              <a href="{{ route('teacher.jeopardy.edit') }}" class="arcade-btn arcade-btn-edit">
                <span class="arcade-btn-icon">✎</span> EDIT
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <style>
    @keyframes arcadeGlow {
      0%, 100% { opacity: 0.6; }
      50% { opacity: 1; }
    }
    
    @keyframes arcadeFloat {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-2px); }
    }
    
    @keyframes dotBlink {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.3; }
    }
    
    .arcade-card {
      background: linear-gradient(135deg, rgba(88,28,135,0.12), rgba(67,20,117,0.08));
      border: 2px solid;
      border-image: linear-gradient(135deg, #a855f7, #ec4899, #a855f7) 1;
      border-radius: 14px;
      padding: 20px;
      transition: all .4s cubic-bezier(0.4, 0, 0.2, 1);
      position: relative;
      overflow: hidden;
      box-shadow: 0 4px 6px rgba(168,85,247,0.1);
    }
    
    .arcade-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(236,72,153,0.1), transparent);
      transition: left 0.5s ease;
    }
    
    .arcade-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 12px 24px rgba(168,85,247,0.25), 0 0 20px rgba(236,72,153,0.15);
      border-image: linear-gradient(135deg, #c084fc, #f472b6, #c084fc) 1;
    }
    
    .arcade-card:hover::before {
      left: 100%;
    }
    
    .arcade-content {
      position: relative;
      z-index: 1;
    }
    
    .arcade-icon {
      width: 64px;
      height: 64px;
      border-radius: 12px;
      background: linear-gradient(135deg, #a855f7, #ec4899);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem;
      box-shadow: 0 4px 14px rgba(168,85,247,0.4), inset 0 2px 0 rgba(255,255,255,0.2);
      border: 2px solid rgba(255,255,255,0.2);
      position: relative;
      animation: arcadeFloat 3s ease-in-out infinite;
    }
    
    .arcade-icon-glow {
      position: absolute;
      inset: -4px;
      border-radius: 14px;
      background: linear-gradient(135deg, #a855f7, #ec4899);
      filter: blur(8px);
      opacity: 0.5;
      animation: arcadeGlow 2s ease-in-out infinite;
      z-index: -1;
    }
    
    .arcade-title {
      font-family: 'Courier New', monospace;
      font-size: 1.5rem;
      font-weight: 900;
      letter-spacing: 2px;
      color: var(--text);
      margin: 0 0 4px 0;
      text-shadow: 2px 2px 0 rgba(168,85,247,0.3);
    }
    
    .arcade-subtitle {
      font-family: 'Courier New', monospace;
      font-size: 0.8rem;
      font-weight: 700;
      letter-spacing: 1px;
      background: linear-gradient(90deg, #a855f7, #ec4899, #a855f7);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin: 0 0 8px 0;
    }
    
    .arcade-desc {
      font-size: 0.95rem;
      color: var(--text-muted);
      margin: 0;
    }
    
    .arcade-divider {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 12px;
      margin: 16px 0;
    }
    
    .arcade-divider::before,
    .arcade-divider::after {
      content: '';
      flex: 1;
      height: 2px;
      background: linear-gradient(90deg, transparent, rgba(168,85,247,0.3), transparent);
    }
    
    .arcade-divider-dot {
      color: #a855f7;
      font-size: 0.6rem;
      animation: dotBlink 1.5s ease-in-out infinite;
    }
    
    .arcade-divider-dot:nth-child(2) {
      animation-delay: 0.3s;
    }
    
    .arcade-divider-dot:nth-child(3) {
      animation-delay: 0.6s;
    }
    
    .arcade-btn {
      flex: 1;
      padding: 11px 20px;
      border: 2px solid;
      border-radius: 8px;
      font-family: 'Courier New', monospace;
      font-size: 0.95rem;
      font-weight: 900;
      letter-spacing: 1px;
      text-decoration: none;
      text-align: center;
      transition: all .3s cubic-bezier(0.4, 0, 0.2, 1);
      cursor: pointer;
      position: relative;
      overflow: hidden;
    }
    
    .arcade-btn-icon {
      display: inline-block;
      transition: transform .3s ease;
    }
    
    .arcade-btn:hover .arcade-btn-icon {
      transform: scale(1.2);
    }
    
    .arcade-btn-play {
      background: linear-gradient(135deg, #10b981, #059669);
      border-color: #10b981;
      color: #fff;
      box-shadow: 0 4px 0 #047857, 0 6px 12px rgba(16,185,129,0.3);
      text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }
    
    .arcade-btn-play:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 0 #047857, 0 8px 16px rgba(16,185,129,0.4);
      color: #fff;
    }
    
    .arcade-btn-play:active {
      transform: translateY(2px);
      box-shadow: 0 2px 0 #047857, 0 4px 8px rgba(16,185,129,0.3);
    }
    
    .arcade-btn-edit {
      background: linear-gradient(135deg, #a855f7, #9333ea);
      border-color: #a855f7;
      color: #fff;
      box-shadow: 0 4px 0 #7e22ce, 0 6px 12px rgba(168,85,247,0.3);
      text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }
    
    .arcade-btn-edit:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 0 #7e22ce, 0 8px 16px rgba(168,85,247,0.4);
      color: #fff;
    }
    
    .arcade-btn-edit:active {
      transform: translateY(2px);
      box-shadow: 0 2px 0 #7e22ce, 0 4px 8px rgba(168,85,247,0.3);
    }
    
    /* Light theme adjustments */
    [data-bs-theme="light"] .arcade-card {
      background: linear-gradient(135deg, rgba(168,85,247,0.08), rgba(236,72,153,0.05));
    }
    </style>

  </div>
</div>

@endsection
