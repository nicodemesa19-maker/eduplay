@extends('layouts.app')
@section('hide-flash-alerts')
@section('content')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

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
  --success: #2BB99B;
  --warning: #D8A33C;
  --danger: #E0616E;
  --info: #5B7CFA;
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
  --success: #12917A;
  --warning: #B07D12;
  --danger: #C93F4E;
  --info: #3D5BDB;
}

* { box-sizing: border-box; }

.notif-page {
  font-family: 'Inter', sans-serif;
  background: var(--bg);
  color: var(--ink);
  min-height: calc(100vh - var(--nav-h));
  padding-bottom: 72px;
  -webkit-font-smoothing: antialiased;
}

/* Header */
.notif-header {
  background: var(--surface);
  border-bottom: 1px solid var(--line);
  padding: 24px 0;
  margin-bottom: 28px;
  position: sticky;
  top: var(--nav-h);
  z-index: 10;
}

.notif-header-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
}

.notif-title-wrap h1 {
  font-size: 20px;
  font-weight: 650;
  margin: 0 0 4px;
  display: flex;
  align-items: center;
  gap: 10px;
  letter-spacing: -.015em;
}

.notif-title-wrap p {
  color: var(--ink-2);
  margin: 0;
  font-size: 13px;
}

.notif-actions {
  display: flex;
  gap: 10px;
  align-items: center;
}

.btn-notif {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 8px 14px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  border: 1px solid;
  cursor: pointer;
  transition: all .15s;
  text-decoration: none;
  white-space: nowrap;
}

.btn-notif-primary {
  background: var(--accent);
  border-color: var(--accent);
  color: #ffffff;
}

.btn-notif-primary:hover {
  filter: brightness(1.1);
  color: #ffffff;
}

.btn-notif-secondary {
  background: var(--surface-2);
  border-color: var(--line);
  color: var(--ink);
}

.btn-notif-secondary:hover {
  background: var(--surface-3);
  color: var(--ink);
}

/* Notification Card */
.notif-card {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 12px;
  padding: 18px 20px;
  margin-bottom: 12px;
  transition: all .2s;
  cursor: pointer;
}

.notif-card:hover {
  border-color: var(--accent);
  box-shadow: 0 4px 12px rgba(0,0,0,.1);
}

[data-bs-theme="light"] .notif-card:hover {
  box-shadow: 0 4px 12px rgba(0,0,0,.06);
}

.notif-card.unread {
  border-left: 3px solid var(--accent);
  background: linear-gradient(to right, var(--accent-wash), var(--surface));
}

.notif-card-inner {
  display: flex;
  align-items: flex-start;
  gap: 16px;
}

.notif-icon-wrap {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  flex-shrink: 0;
}

.notif-content {
  flex: 1;
  min-width: 0;
}

.notif-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 6px;
}

.notif-title {
  font-weight: 600;
  font-size: 14px;
  color: var(--ink);
  margin: 0;
  display: flex;
  align-items: center;
  gap: 8px;
}

.badge-new {
  background: var(--accent);
  color: #ffffff;
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .3px;
}

.notif-actions-inline {
  display: flex;
  gap: 6px;
}

.btn-icon-sm {
  width: 28px;
  height: 28px;
  border-radius: 7px;
  border: 1px solid var(--line);
  background: var(--surface-2);
  color: var(--ink-2);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all .15s;
  font-size: 13px;
}

.btn-icon-sm:hover {
  background: var(--surface-3);
  color: var(--ink);
}

.btn-icon-sm.danger:hover {
  background: var(--danger);
  border-color: var(--danger);
  color: #ffffff;
}

.notif-message {
  color: var(--ink-2);
  font-size: 13px;
  line-height: 1.6;
  margin: 0 0 10px;
}

.notif-meta {
  display: flex;
  align-items: center;
  gap: 14px;
  font-size: 12px;
  color: var(--ink-3);
}

.notif-meta-item {
  display: inline-flex;
  align-items: center;
  gap: 5px;
}

/* Type Colors */
.type-success { background: rgba(43,185,155,.12); color: var(--success); }
.type-warning { background: rgba(216,163,60,.12); color: var(--warning); }
.type-danger { background: rgba(224,97,110,.12); color: var(--danger); }
.type-info { background: var(--accent-wash); color: var(--info); }
.type-achievement { background: rgba(139,92,246,.12); color: #8B5CF6; }

/* Alert */
.alert-notif {
  padding: 14px 18px;
  border-radius: 10px;
  margin-bottom: 24px;
  display: flex;
  align-items: center;
  gap: 12px;
  border: 1px solid;
  font-size: 13px;
  font-weight: 500;
}

.alert-notif-success {
  background: rgba(43,185,155,.1);
  border-color: var(--success);
  color: var(--success);
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 80px 20px;
}

.empty-icon {
  font-size: 60px;
  opacity: .3;
  margin-bottom: 16px;
}

.empty-title {
  font-size: 18px;
  font-weight: 650;
  color: var(--ink);
  margin-bottom: 8px;
  letter-spacing: -.015em;
}

.empty-text {
  color: var(--ink-2);
  font-size: 14px;
}

/* Responsive */
@media (max-width: 768px) {
  .notif-header {
    padding: 16px 0;
    position: relative;
    top: 0;
  }
  
  .notif-header-inner {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .notif-actions {
    width: 100%;
  }
  
  .btn-notif {
    flex: 1;
    justify-content: center;
  }
  
  .notif-card {
    padding: 14px 16px;
  }
  
  .notif-icon-wrap {
    width: 36px;
    height: 36px;
    font-size: 18px;
  }
  
  .notif-title {
    font-size: 13px;
  }
  
  .notif-message {
    font-size: 12px;
  }
  
  .notif-meta {
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
  }
}

@media (max-width: 575px) {
  .notif-header-inner {
    position: relative;
  }
  
  .notif-actions {
    position: absolute;
    top: 0;
    right: 0;
    width: auto;
  }
  
  .notif-actions form {
    display: none;
  }
  
  .btn-notif {
    padding: 7px 12px;
    font-size: 12px;
  }
}
</style>

<div class="notif-page">
  <div class="notif-header">
    <div class="container-lg px-4">
      <div class="notif-header-inner">
        <div class="notif-title-wrap">
          <h1>
            <i class="bi bi-bell-fill"></i>
            Notifications
          </h1>
          <p>Stay updated with important alerts and activities</p>
        </div>
        <div class="notif-actions">
          @if(Auth::user()->unreadNotificationsCount() > 0)
            <form method="POST" action="{{ route('notifications.mark-all-read') }}">
              @csrf
              <button type="submit" class="btn-notif btn-notif-secondary">
                <i class="bi bi-check-all"></i>
                Mark All Read
              </button>
            </form>
          @endif
          <a href="{{ Auth::user()->role === 'admin' ? route('admin.dashboard') : route('teacher.dashboard') }}" class="btn-notif btn-notif-primary">
            <i class="bi bi-arrow-left"></i>
            Back
          </a>
        </div>
      </div>
    </div>
  </div>

  <div class="container-lg px-4">
    @if($notifications->count() > 0)
      @foreach($notifications as $notif)
        <div class="notif-card {{ $notif->isRead() ? '' : 'unread' }}"
             onclick="markAsRead({{ $notif->id }}, '{{ $notif->link }}')">
          <div class="notif-card-inner">
            <div class="notif-icon-wrap type-{{ $notif->type }}">
              {{ $notif->getIcon() }}
            </div>
            <div class="notif-content">
              <div class="notif-top">
                <h3 class="notif-title">
                  {{ $notif->title }}
                  @if(!$notif->isRead())
                    <span class="badge-new">New</span>
                  @endif
                </h3>
                <div class="notif-actions-inline" onclick="event.stopPropagation();">
                  @if(!$notif->isRead())
                    <button class="btn-icon-sm" onclick="markAsRead({{ $notif->id }})" title="Mark as read">
                      <i class="bi bi-check"></i>
                    </button>
                  @endif
                  <form method="POST" action="{{ route('notifications.delete', $notif->id) }}" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-icon-sm danger" title="Delete">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </div>
              </div>
              <p class="notif-message">{{ $notif->message }}</p>
              <div class="notif-meta">
                <span class="notif-meta-item">
                  <i class="bi bi-clock"></i> {{ $notif->getTimeAgo() }}
                </span>
                <span class="notif-meta-item">
                  <i class="bi bi-tag"></i> {{ ucfirst($notif->type) }}
                </span>
              </div>
            </div>
          </div>
        </div>
      @endforeach

      <!-- Pagination -->
      <div class="d-flex justify-content-center mt-4">
        {{ $notifications->links() }}
      </div>
    @else
      <div class="empty-state">
        <div class="empty-icon">🔕</div>
        <h3 class="empty-title">No Notifications</h3>
        <p class="empty-text">You're all caught up! Check back later for updates.</p>
      </div>
    @endif
  </div>
</div>

<script>
function markAsRead(notifId, link = null) {
  fetch(`/notifications/${notifId}/read`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    }
  }).then(() => {
    if (link && link !== 'null' && link !== '') {
      window.location.href = link;
    } else {
      location.reload();
    }
  });
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@endsection
