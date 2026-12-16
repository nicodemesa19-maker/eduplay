# Game Scoring Fix - Apply Base-40 Scoring to All Games

## Summary
This document tracks the fixes needed to make all games use base-40 scoring (40-100) for level progression and display, while keeping accuracy (0-100%) for exports only.

## Games Fixed
✅ MDAS Maze - COMPLETED
✅ Geometry Grid - PARTIALLY (saveProgress fixed, endLevel needs manual fix)
⏳ Time Quest - PENDING
⏳ The Metric Quest - PENDING  
⏳ Math Card Match - PENDING
⏳ Rocket Math - PENDING
⏳ Number Wars - PENDING
⏳ Factor Pond - PENDING

## Changes Made

### 1. MDAS Maze ✅
- Changed pass threshold from `scorePercentage >= 75` to `base40Score >= 58`
- Changed display from showing accuracy percentage to showing base-40 score prominently
- Now shows: "Score: 80 / 100" with accuracy as secondary info

### 2. Geometry Grid ⏳
- Changed `saveProgress` to use score directly
- **TODO**: Fix `endLevel()` function to calculate base-40 score and use it for pass/fail logic

## Remaining Fixes Needed

### Time Quest
- Change from raw percentage to base-40 scoring
- Update `$.post('/student/update-progress')` to send base-40 score

### The Metric Quest  
- Already uses base-40, but verify display shows score not accuracy
- Change "70% Accuracy to Advance" to "Score of 70 to Advance"

### Math Card Match
- Replace time-based scoring (40, 70, 100) with accuracy-based base-40
- Calculate: `Math.round(40 + (matchedCount / WIN_PAIRS) * 60)`

### Rocket Math
- Already uses base-40 formula, verify logic is correct
- Clarify what `GameState.score` represents

### Number Wars
- Already uses base-40, verify display

### Factor Pond
- Already uses base-40, verify display

## Base-40 Score Thresholds

| Stars | Base-40 Score | Accuracy Equivalent |
|-------|---------------|---------------------|
| 3 ⭐⭐⭐ | 85-100 | 75-100% |
| 2 ⭐⭐ | 70-84 | 50-74% |
| 1 ⭐ | 58-69 | 30-49% |
| 0 (Fail) | 40-57 | 0-29% |

## Formula
```javascript
const base40Score = Math.round(40 + (correctCount / totalQuestions) * 60);
const passed = base40Score >= 58; // Minimum score to advance
```
