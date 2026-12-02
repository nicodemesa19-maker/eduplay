@extends('layouts.app')
@section('content')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

:root {
  --primary: #4F46E5;
  --primary-light: #6366F1;
  --success: #10B981;
  --warning: #F59E0B;
  --danger: #EF4444;
  --info: #3B82F6;
  --bg: #F9FAFB;
  --surface: #FFFFFF;
  --border: #E5E7EB;
  --text: #111827;
  --text-secondary: #6B7280;
  --text-muted: #9CA3AF;
  --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1);
  --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
}

[data-bs-theme="dark"] {
  --primary: #6366F1;
  --bg: #111827;
  --surface: #1F2937;
  --border: #374151;
  --text: #F9FAFB;
  --text-secondary: #D1D5DB;
  --text-muted: #9CA3AF;
  --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.5);
}

* { box-sizing: border-box; }
body {
  font-family: 'Inter', sans-serif;
  background: var(--bg);
  color: var(--text);
  -webkit-font-smoothing: antialiased;
}

.page-header {
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  padding: 1.5rem 0;
  margin-bottom: 2rem;
}

.page-title {
  font-size: 1.875rem;
  font-weight: 700;
  color: var(--text);
  margin: 0 0 0.25rem;
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.page-subtitle {
  color: var(--text-secondary);
  font-size: 0.95rem;
  margin: 0;
}

.action-bar {
  display: flex;
  gap: 0.75rem;
  align-items: center;
}

.btn-pro {
  padding: 0.625rem 1.25rem;
  border-radius: 0.5rem;
  font-weight: 600;
  font-size: 0.875rem;
  border: 1px solid;
  transition: all 0.15s;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  text-decoration: none;
  cursor: pointer;
}

.btn-primary {
  background: var(--primary);
  border-color: var(--primary);
  color: white;
}

.btn-primary:hover {
  background: var(--primary-light);
  border-color: var(--primary-light);
  color: white;
}

.btn-secondary {
  background: var(--surface);
  border-color: var(--border);
  color: var(--text);
}

.btn-secondary:hover {
  background: var(--bg);
  color: var(--text);
}

/* Notification Cards */
.notification-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 0.75rem;
  padding: 1.25rem;
  margin-bottom: 1rem;
  transition: all 0.2s;
  cursor: pointer;
}

.notification-card:hover {
  box-shadow: var(--shadow-lg);
  border-color: var(--primary);
  transform: translateY(-1px);
}

.notification-card.unread {
  border-left: 4px solid var(--primary);
  background: linear-gradient(to right, rgba(79, 70, 229, 0.03), var(--surface));
}

.notif-header {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 0.75rem;
}

.notif-icon {
  width: 48px;
  height: 48px;
  border-radius: 0.75rem;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  flex-shrink: 0;
}

.notif-content {
  flex: 1;
  min-width: 0;
}

.notif-title {
  font-weight: 600;
  font-size: 1rem;
  color: var(--text);
  margin: 0 0 0.375rem;
}

.notif-message {
  color: var(--text-secondary);
  font-size: 0.875rem;
  line-height: 1.5;
  margin: 0;
}

.notif-meta {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-top: 0.75rem;
  font-size: 0.8125rem;
  color: var(--text-muted);
}

.notif-actions {
  display: flex;
  gap: 0.5rem;
  margin-left: auto;
}

.btn-icon {
  width: 32px;
  height: 32px;
  border-radius: 0.5rem;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.15s;
}

.btn-icon:hover {
  background: var(--bg);
  color: var(--text);
  border-color: var(--text-muted);
}

.btn-icon.danger:hover {
  background: var(--danger);
  border-color: var(--danger);
  color: white;
}

.badge-new {
  background: var(--primary);
  color: white;
  padding: 0.125rem 0.5rem;
  border-radius: 9999px;
  font-size: 0.75rem;
  font-weight: 600;
}

.empty-state {
  text-align: center;
  padding: 4rem 2rem;
}

.empty-icon {
  font-size: 4rem;
  opacity: 0.3;
  margin-bottom: 1rem;
}

.empty-title {
  font-size: 1.25rem;
  font-weight: 600;
  color: var(--text);
  margin-bottom: 0.5rem;
}

.empty-text {
  color: var(--text-secondary);
  font-size: 0.95rem;
}

/* Type Colors */
.type-success { background: rgba(16, 185, 129, 0.1); color: var(--success); }
.type-warning { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
.type-danger { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
.type-info { background: rgba(59, 130, 246, 0.1); color: var(--info); }
.type-achievement { background: rgba(139, 92, 246, 0.1); color: #8B5CF6; }

/* Alerts */
.alert-pro {
  padding: 1rem 1.25rem;
  border-radius: 0.75rem;
  margin-bottom: 1.5rem;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  border: 1px solid;
}

.alert-success {
  background: rgba(16, 185, 129, 0.1);
  border-color: var(--success);
  color: var(--success);
}

/* Mobile Responsive */
@media (max-width: 768px) {
  .page-header {
    padding: 1rem 0;
  }
  
  .page-title {
    font-size: 1.5rem;
  }
  
  .action-bar {
    width: 100%;
    margin-top: 1rem;
  }
  
  .btn-pro {
    flex: 1;
    justify-content: center;
  }
  
  .notification-card {
    padding: 1rem;
  }
  
  .notif-icon {
    width: 40px;
    height: 40px;
    font-size: 1.25rem;
  }
  
  .notif-title {
    font-size: 0.925rem;
  }
  
  .notif-message {
    font-size: 0.8125rem;
  }
}

@media (max-width: 575px) {
  .page-header {
    position: relative;
  }
  
  .page-header .container > .d-flex {
    flex-direction: column;
    align-items: flex-start !important;
  }
  
  .action-bar {
    position: absolute;
    top: 1rem;
    right: 1rem;
    width: auto;
  }
  
  .action-bar form {
    display: none; /* Hide Mark All Read on mobile */
  }
  
  .btn-pro {
    padding: 0.5rem 0.875rem;
    font-size: 0.8125rem;
  }
  
  .notif-meta {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
  }
  
  .notif-actions {
    width: 100%;
    justify-content: flex-end;
    margin-left: 0;
  }
}
</style>

<div class="page-header">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h1 class="page-title">
          <i class="bi bi-bell"></i>
          Notifications
        </h1>
        <p class="page-subtitle">Stay updated with important alerts and activities</p>
      </div>
      <div class="action-bar">
        @if(Auth::user()->unreadNotificationsCount() > 0)
          <form method="POST" action="{{ route('notifications.mark-all-read') }}">
            @csrf
            <button type="submit" class="btn-pro btn-secondary">
              <i class="bi bi-check-all"></i>
              Mark All Read
            </button>
          </form>
        @endif
        <a href="{{ Auth::user()->role === 'admin' ? route('admin.dashboard') : route('teacher.dashboard') }}" class="btn-pro btn-primary">
          <i class="bi bi-arrow-left"></i>
          Back
        </a>
      </div>
    </div>
  </div>
</div>

<div class="container py-4">
  @if(session('success'))
    <div class="alert-pro alert-success">
      <i class="bi bi-check-circle-fill"></i>
      <span>{{ session('success') }}</span>
    </div>
  @endif

  @if($notifications->count() > 0)
    @foreach($notifications as $notif)
      <div class="notification-card {{ $notif->isRead() ? '' : 'unread' }}"
           onclick="markAsRead({{ $notif->id }}, '{{ $notif->link }}')">
        <div class="notif-header">
          <div class="notif-icon type-{{ $notif->type }}">
            {{ $notif->getIcon() }}
          </div>
          <div class="notif-content">
            <h3 class="notif-title">
              {{ $notif->title }}
              @if(!$notif->isRead())
                <span class="badge-new">New</span>
              @endif
            </h3>
            <p class="notif-message">{{ $notif->message }}</p>
            <div class="notif-meta">
              <span>
                <i class="bi bi-clock"></i> {{ $notif->getTimeAgo() }}
              </span>
              <span>
                <i class="bi bi-tag"></i> {{ ucfirst($notif->type) }}
              </span>
            </div>
          </div>
          <div class="notif-actions" onclick="event.stopPropagation();">
            @if(!$notif->isRead())
              <button class="btn-icon" onclick="markAsRead({{ $notif->id }})" title="Mark as read">
                <i class="bi bi-check"></i>
              </button>
            @endif
            <form method="POST" action="{{ route('notifications.delete', $notif->id) }}" class="d-inline">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn-icon danger" title="Delete">
                <i class="bi bi-trash"></i>
              </button>
            </form>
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
