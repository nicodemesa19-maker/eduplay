@extends('layouts.app')
@section('content')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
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
  --accent-in: #ffffff;
  --accent-wash: rgba(91,124,250,.12);
  --good: #2BB99B;
  --warn: #D8A33C;
  --err: #E0616E;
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
  --warn: #B07D12;
  --err: #C93F4E;
}

.games-page {
  background: var(--bg);
  min-height: calc(100vh - var(--nav-h));
  padding-bottom: 72px;
  color: var(--ink);
  font-size: 14px;
  line-height: 1.5;
  -webkit-font-smoothing: antialiased;
}

/* Header */
.games-header {
  background: var(--surface);
  border-bottom: 1px solid var(--line);
  padding: 24px 0;
  margin-bottom: 28px;
}

.games-header h1 {
  font-size: 20px;
  font-weight: 650;
  margin: 0 0 4px;
  letter-spacing: -.015em;
  display: flex;
  align-items: center;
  gap: 10px;
}

.games-header p {
  color: var(--ink-2);
  margin: 0;
  font-size: 13px;
}

.btn-back {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 8px 14px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  border: 1px solid var(--line);
  background: var(--surface-2);
  color: var(--ink);
  text-decoration: none;
  transition: all .15s;
  margin-bottom: 16px;
}

.btn-back:hover {
  background: var(--surface-3);
  color: var(--ink);
}

/* Game Cards */
.game-card {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 12px;
  overflow: hidden;
  transition: all .2s;
  text-decoration: none;
  display: block;
  height: 100%;
}

.game-card:hover {
  border-color: var(--accent);
  box-shadow: 0 4px 12px rgba(0,0,0,.1);
  transform: translateY(-2px);
}

[data-bs-theme="light"] .game-card:hover {
  box-shadow: 0 4px 12px rgba(0,0,0,.06);
}

.game-card-header {
  padding: 20px;
  border-bottom: 1px solid var(--line-soft);
  display: flex;
  align-items: flex-start;
  gap: 16px;
}

.game-icon {
  width: 48px;
  height: 48px;
  border-radius: 10px;
  background: var(--accent-wash);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  flex-shrink: 0;
}

.game-info {
  flex: 1;
  min-width: 0;
}

.game-title {
  font-size: 15px;
  font-weight: 650;
  color: var(--ink);
  margin: 0 0 4px;
  letter-spacing: -.01em;
}

.game-meta {
  font-size: 12px;
  color: var(--ink-3);
  display: flex;
  align-items: center;
  gap: 12px;
}

.level-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 3px 10px;
  border-radius: 6px;
  background: var(--accent-wash);
  color: var(--accent);
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: .3px;
}

.game-card-body {
  padding: 20px;
}

.game-desc {
  font-size: 13px;
  color: var(--ink-2);
  line-height: 1.6;
  margin: 0 0 16px;
}

.progress-section {
  margin-bottom: 16px;
}

.progress-label {
  display: flex;
  justify-content: space-between;
  font-size: 11px;
  color: var(--ink-3);
  text-transform: uppercase;
  letter-spacing: .5px;
  margin-bottom: 8px;
  font-weight: 600;
}

.progress-bar-wrap {
  height: 6px;
  border-radius: 3px;
  background: var(--line-soft);
  overflow: hidden;
}

.progress-bar-fill {
  height: 100%;
  border-radius: 3px;
  transition: width 1s cubic-bezier(.4,0,.2,1);
  width: 0;
}

.btn-view-map {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  padding: 10px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  border: 1px solid var(--accent);
  background: var(--accent);
  color: var(--accent-in);
  text-decoration: none;
  transition: all .15s;
}

.btn-view-map:hover {
  filter: brightness(1.1);
  color: var(--accent-in);
}

/* Empty State */
.empty-state {
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 12px;
  padding: 60px 20px;
  text-align: center;
}

.empty-icon {
  font-size: 48px;
  opacity: .3;
  margin-bottom: 16px;
}

.empty-title {
  font-size: 16px;
  font-weight: 650;
  color: var(--ink);
  margin-bottom: 8px;
  letter-spacing: -.015em;
}

.empty-text {
  color: var(--ink-2);
  font-size: 13px;
}

/* Responsive */
@media (max-width: 768px) {
  .games-header {
    padding: 16px 0;
  }
  
  .games-header h1 {
    font-size: 18px;
  }
  
  .game-card-header {
    padding: 16px;
  }
  
  .game-card-body {
    padding: 16px;
  }
  
  .game-icon {
    width: 40px;
    height: 40px;
    font-size: 20px;
  }
  
  .game-title {
    font-size: 14px;
  }
  
  .game-meta {
    font-size: 11px;
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
  }
}
</style>

<div class="games-page">
  <div class="games-header">
    <div class="container-lg px-4">
      <a href="{{ route('student.dashboard') }}" class="btn-back">
        <i class="bi bi-arrow-left"></i> Dashboard
      </a>
      <h1>
        <i class="bi bi-controller"></i>
        Game Arena
      </h1>
      <p>Choose a game to practice your math skills</p>
    </div>
  </div>

  <div class="container-lg px-4">
    @if($games->isEmpty())
      <div class="empty-state">
        <div class="empty-icon">🎮</div>
        <h3 class="empty-title">No Games Available</h3>
        <p class="empty-text">Check back later for new games.</p>
      </div>
    @else
      <div class="row g-4">
        @foreach($games as $game)
          @php
            $sp = $progress[$game->id] ?? null;
            $cl = $sp->current_level ?? 1;
            $hi = $sp->avg_score ?? 0;
            $pct = $hi > 0 ? round(($cl / $game->total_levels) * 100) : 0;
            
            $gameEmojis = [
              'math_card_match' => '🃏',
              'number_wars' => '⚔️',
              'rocket_math' => '🚀',
              'factor_pond' => '🐸',
              'time_quest' => '🌍',
              'mdas_maze' => '🎲',
              'the_metric_quest' => '📏',
              'geometry_grid' => '📐'
            ];
            
            $gameColors = [
              'math_card_match' => '#2BB99B',
              'number_wars' => '#E0616E',
              'rocket_math' => '#5B7CFA',
              'factor_pond' => '#2BB99B',
              'time_quest' => '#D8A33C',
              'mdas_maze' => '#8B5CF6',
              'the_metric_quest' => '#F97316',
              'geometry_grid' => '#10B981'
            ];
            
            $emoji = $gameEmojis[$game->name] ?? '🎮';
            $color = $gameColors[$game->name] ?? '#5B7CFA';
          @endphp
          
          <div class="col-md-6">
            <div class="game-card">
              <div class="game-card-header">
                <div class="game-icon">{{ $emoji }}</div>
                <div class="game-info">
                  <h3 class="game-title">{{ $game->display_name }}</h3>
                  <div class="game-meta">
                    <span><i class="bi bi-layers"></i> {{ $game->total_levels }} levels</span>
                    <span><i class="bi bi-star"></i> {{ number_format($hi, 1) }} avg</span>
                  </div>
                </div>
                <div class="level-badge">
                  <i class="bi bi-award"></i> Level {{ $cl }}
                </div>
              </div>
              <div class="game-card-body">
                <p class="game-desc">{{ $game->description }}</p>
                
                <div class="progress-section">
                  <div class="progress-label">
                    <span>Progress</span>
                    <span>{{ $cl }} / {{ $game->total_levels }}</span>
                  </div>
                  <div class="progress-bar-wrap">
                    <div class="progress-bar-fill" style="background:{{ $color }};" data-width="{{ $pct }}"></div>
                  </div>
                </div>
                
                <a href="{{ route('student.map', $game->name) }}" class="btn-view-map">
                  <i class="bi bi-map"></i> View Map
                </a>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
setTimeout(() => {
  document.querySelectorAll('[data-width]').forEach(el => {
    el.style.width = el.dataset.width + '%';
  });
}, 100);
</script>
@endsection
