# Daily Student Encouragement Notifications

## Overview
This feature sends automatic daily encouragement and reminder notifications to students to keep them engaged with learning.

## Features
- **Morning Messages (9 AM)**: Encouraging students to start their day with learning
- **Afternoon Reminders (3 PM)**: Gentle reminders to practice if they haven't played yet
- **8 Unique Encouragement Messages**: Rotating positive messages to keep content fresh
- **3 Reminder Messages**: For students who need a gentle nudge
- **Duplicate Prevention**: Won't send multiple notifications on the same day
- **Only Active Students**: Only sends to active, non-archived students

## Message Examples

### Encouragement Messages
- 🌟 Ready to Learn Today?
- 🎯 You're Doing Great!
- 🚀 Let's Make Today Count!
- ⭐ Time to Shine!
- 🎮 Game Time!
- 💪 You Got This!
- 🌈 New Day, New Progress!
- 🏆 Build Your Streak!

### Reminder Messages
- 📚 Don't Forget to Practice!
- 🎯 Miss Me?
- ⏰ Reminder: Play & Learn!

## How It Works

### Automatic Scheduling
The notifications are scheduled to run automatically:
- **9:00 AM** - Morning encouragement
- **3:00 PM** - Afternoon reminder

### Manual Testing
You can test the command manually at any time:
```bash
php artisan students:send-daily-encouragement
```

### Schedule Configuration
The schedule is configured in `routes/console.php`:
```php
Schedule::command('students:send-daily-encouragement')
    ->twiceDaily(9, 15)
    ->timezone('Asia/Manila')
```

## Setup Instructions

### For Development (Windows/XAMPP)

Since you're using XAMPP, the Laravel scheduler won't run automatically. You have two options:

#### Option 1: Run Manually When Needed
```bash
php artisan students:send-daily-encouragement
```

#### Option 2: Set Up Windows Task Scheduler

1. Open **Task Scheduler** (search in Windows)
2. Click **Create Basic Task**
3. Name it: "EduPlay Daily Notifications"
4. Trigger: **Daily**
5. Time: **9:00 AM** (create another task for 3:00 PM)
6. Action: **Start a program**
7. Program: `C:\xampp\php\php.exe`
8. Arguments: `C:\xampp\htdocs\eduplay\artisan students:send-daily-encouragement`
9. Start in: `C:\xampp\htdocs\eduplay`
10. Click **Finish**

Repeat steps 1-10 for the 3:00 PM reminder.

### For Production (Linux Server)

Add this line to your crontab:
```bash
* * * * * cd /path/to/eduplay && php artisan schedule:run >> /dev/null 2>&1
```

This will check for scheduled tasks every minute and run them at the appropriate times.

## Viewing Notifications

Students will see notifications:
1. **Notification Bell Icon** - Shows unread count badge
2. **Dropdown Menu** - Click bell to see recent notifications
3. **Full Page** - Click "View All" for complete history

## Customization

To modify messages, edit the file:
```
app/Console/Commands/SendDailyStudentEncouragement.php
```

Look for these arrays:
- `$encouragementMessages` - Morning/general messages
- `$reminderMessages` - Afternoon reminder messages

## Monitoring

To check if notifications are being sent:
1. Run the command manually and check the output
2. Check the `notifications` table in the database
3. Log in as a student and check the notification dropdown

## Troubleshooting

### No Notifications Appearing
- Verify students are marked as `is_active = true`
- Check that students aren't archived (`archived_at` should be NULL)
- Run command manually to see errors: `php artisan students:send-daily-encouragement`

### Duplicate Notifications
- The system prevents duplicates automatically
- Each student can only receive ONE `daily_encouragement` notification per day

### Command Times Out
- This might happen with a very large number of students (1000+)
- The command processes students efficiently, but check your database connection

## Database Schema

Notifications are stored in the `notifications` table:
```sql
- user_id: Student receiving the notification
- type: 'daily_encouragement'
- title: Short title (e.g., "🌟 Ready to Learn Today?")
- message: Full message
- read_at: NULL for unread, timestamp when marked as read
- created_at: When notification was sent
```

## Future Enhancements

Possible improvements:
- Personalized messages based on student's favorite games
- Streak reminders for students with active learning streaks
- Achievement notifications when students reach milestones
- Parent/teacher digest emails summarizing student activity
