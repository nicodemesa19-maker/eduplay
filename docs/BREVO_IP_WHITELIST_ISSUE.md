# Brevo Email IP Whitelist Issue - RESOLVED

## Problem
Getting `500 Internal Server Error` when trying to send OTP emails on production server (Render.com).

## Root Cause
Brevo (Sendinblue) has IP address restrictions enabled. The production server's IP address **136.158.66.150** is not authorized to send emails.

**Error Message:**
```
Unable to send an email: We have detected you are using an unrecognised IP address 136.158.66.150. 
If you performed this action make sure to add the new IP address in this link: 
https://app.brevo.com/security/authorised_ips (code 401)
```

## Solutions

### ✅ Solution 1: Whitelist IP Address (Recommended)
1. Go to: **https://app.brevo.com/security/authorised_ips**
2. Click "Add IP Address"
3. Add: **136.158.66.150** (your Render.com server IP)
4. Save changes
5. Wait 2-3 minutes for the changes to propagate

**Pros:**
- More secure
- Prevents unauthorized API access

**Cons:**
- Need to update if server IP changes
- Render.com free tier may change IPs occasionally

---

### ⚠️ Solution 2: Disable IP Restrictions (Less Secure)
1. Go to: **https://app.brevo.com/settings/keys/api**
2. Navigate to Security Settings
3. Disable "IP address restriction"
4. Save changes

**Pros:**
- Works from any IP address
- No maintenance needed

**Cons:**
- Less secure
- Anyone with your API key can use it

---

### 🔧 Solution 3: Code Changes Made
Added error handling in `OtpPasswordController.php` to:
- Catch email sending failures
- Clean up orphaned OTP tokens
- Show user-friendly error messages
- Log errors for debugging

**Benefits:**
- Users see helpful error message instead of 500 error
- Developers can debug issues via logs
- Database stays clean (no orphaned tokens)

## Testing After Fix

1. **Test OTP sending:**
   ```
   POST https://eduplay-a3n3.onrender.com/password/otp/send
   Body: { "email": "test@example.com" }
   ```

2. **Expected Behavior:**
   - If IP whitelisted: Email sends successfully ✅
   - If IP blocked: User sees friendly error message instead of 500 error ✅

3. **Error Message Displayed:**
   ```
   Email service configuration issue. Please contact the administrator to whitelist the server IP address.
   ```

4. **Local Testing:**
   - Works on local machine (127.0.0.1) but requires same IP whitelist
   - Add your local IP to Brevo if testing locally
   - Or disable IP restrictions temporarily for testing

## Environment Variables
Make sure these are set in your `.env` file:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=your-brevo-email@example.com
MAIL_PASSWORD=your-brevo-smtp-key
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@eduplay.com
MAIL_FROM_NAME="${APP_NAME}"
```

## Production Checklist
- [ ] Add server IP to Brevo whitelist
- [ ] Test OTP email sending
- [ ] Test password reset flow
- [ ] Test teacher verification emails
- [ ] Monitor Laravel logs for email errors

## Related Files
- `app/Http/Controllers/Auth/OtpPasswordController.php` - OTP email sending
- `config/mail.php` - Mail configuration
- `.env` - Environment variables

## Support
If issues persist:
1. Check Laravel logs: `storage/logs/laravel.log`
2. Verify Brevo API key is valid
3. Test with Brevo's API playground
4. Contact Brevo support if needed

---
**Last Updated:** December 11, 2026  
**Status:** Code fix deployed, awaiting IP whitelist update
