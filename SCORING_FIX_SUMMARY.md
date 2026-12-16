# Game Scoring System Fix Summary

## Issue
Games were displaying **accuracy percentage (0-100%)** instead of **base-40 score (40-100)**, making it appear that students couldn't advance to the next level even though the backend was storing the correct base-40 scores.

## Solution
Changed all games to:
1. **Calculate base-40 score** for level progression: `score = 40 + (correct / total) * 60`
2. **Use score-based thresholds** for pass/fail (not accuracy percentages)
3. **Display score prominently** (40-100 scale) with accuracy as secondary info
4. **Keep accuracy data** for exports and teacher analytics only

---

## Games Status

### ✅ MDAS Maze - **FIXED**
**Changes:**
- Pass threshold changed from `scorePercentage >= 75` to `base40Score >= 58`
- Display changed from "4 / 6 correct (67%)" to "Score: 80 / 100" (with accuracy secondary)
- Star thresholds now use base-40 scores:
  - 3 stars: score >= 85 (75% accuracy)
  - 2 stars: score >= 70 (50% accuracy)
  - 1 star: score >= 58 (30% accuracy)

### ✅ The Metric Quest - **FIXED**
**Changes:**
- Pass threshold changed from `correctCount >= QUESTIONS_PER_LEVEL * 0.6` to `base40Score >= 76`
- Objective text changed from "70% Accuracy to Advance" to "Score 76+ to Advance"
- Already was using base-40 for backend, now uses it for display too

### ✅ Time Quest - **ALREADY CORRECT**
- Already using base-40: `const pct = Math.round(40 + (correctCount / Math.max(1, TOTAL_ROUNDS)) * 60);`
- Sending base-40 score to backend
- No changes needed

### ⏳ Geometry Grid - **PARTIALLY FIXED**
**Changes Made:**
- `saveProgress()` now uses score directly (not recalculating base-40)
- Pass threshold changed from `S.correct >= 4` to `score >= 64`

**Still Needs:**
- `endLevel()` function needs to calculate base-40 score
- Display needs to show base-40 score instead of internal game points

### ✅ Factor Pond - **ALREADY CORRECT**
- Already calculates base-40: `Math.round(40 + (Math.min(score, totalQ) / totalQ) * 60)`
- Sends base-40 to backend
- No changes needed

### ✅ Number Wars - **ALREADY CORRECT**
- Already calculates base-40: `Math.round(40 + (correctCount / Math.max(1, totalAttempts)) * 60)`
- Sends base-40 to backend
- No changes needed

### ⚠️ Rocket Math - **NEEDS VERIFICATION**
**Current State:**
- Uses base-40 formula
- Unclear if `GameState.score` represents question count or internal points
- Display might be confusing

**Recommendation:** Verify that display shows base-40 score clearly

### ❌ Math Card Match - **NEEDS COMPLETE OVERHAUL**
**Current Issue:**
- Uses time-based scoring (40, 70, or 100 only)
- Not related to accuracy at all

**Needed Changes:**
```javascript
// Replace this:
const st = seconds <= 90 ? 3 : seconds <= 150 ? 2 : 1;
const starScore = st === 3 ? 100 : st === 2 ? 70 : 40;

// With this:
const base40Score = Math.round(40 + (matchedCount / WIN_PAIRS) * 60);
const passed = base40Score >= 58;
```

---

## Base-40 Score Thresholds

### For 3-Star System:
| Stars | Base-40 Score Range | Accuracy Equivalent | Pass/Fail |
|-------|---------------------|---------------------|-----------|
| ⭐⭐⭐ 3 stars | 85-100 | 75-100% | PASS |
| ⭐⭐ 2 stars | 70-84 | 50-74% | PASS |
| ⭐ 1 star | 58-69 | 30-49% | PASS |
| 0 stars | 40-57 | 0-29% | FAIL |

### Pass Threshold:
- **Minimum score to advance: 58 / 100**
- Equivalent to 30% accuracy
- Formula: `const passed = base40Score >= 58;`

---

## Standard Base-40 Implementation

### Formula:
```javascript
const base40Score = Math.round(40 + (correctCount / totalQuestions) * 60);
```

### Pass/Fail Logic:
```javascript
const passed = base40Score >= 58; // 30% accuracy minimum
```

### Star Calculation:
```javascript
let stars = 0;
if (base40Score >= 85) stars = 3;        // 75% accuracy
else if (base40Score >= 70) stars = 2;   // 50% accuracy
else if (base40Score >= 58) stars = 1;   // 30% accuracy
```

### Display Format:
```javascript
// PRIMARY: Show base-40 score
`Score: ${base40Score} / 100`

// SECONDARY: Show accuracy for learning context
`${correctCount} / ${totalQuestions} correct (${accuracyPercent}%)`
```

### Backend Submission:
```javascript
fetch('/student/update-progress', {
    method: 'POST',
    body: JSON.stringify({
        score: base40Score,              // 40-100 scale
        passed: passed ? 1 : 0,
        correct_count: correctCount,     // For accuracy calculation
        total_questions: totalQuestions, // For accuracy calculation
        // ... other fields
    })
});
```

---

## Testing Checklist

For each game, verify:
- [ ] Score displayed is 40-100 range (not 0-100%)
- [ ] Can advance to next level with 30% accuracy (score 58+)
- [ ] Cannot advance with less than 30% accuracy (score < 58)
- [ ] Database stores base-40 score (40-100)
- [ ] Exports include both score AND accuracy
- [ ] Star system works with base-40 thresholds

---

## Impact on Exports

Teacher export files should show BOTH metrics:
- **Score (40-100):** For overall performance and rankings
- **Accuracy (0-100%):** For detailed learning insights

Example export columns:
- Student Name
- Game
- Level
- **Score** (40-100)
- **Accuracy** (0-100%)
- Correct Count
- Total Questions
- Time Taken
