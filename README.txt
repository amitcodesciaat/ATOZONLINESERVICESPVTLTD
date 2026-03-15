# A to Z Online Service Pvt Ltd - Website Files

## Files Included
- `index.html`     → Main website (all sections)
- `style.css`      → All styling and responsive design
- `script.js`      → Interactivity (menu, FAQ, animations, form)
- `contact.php`    → Backend contact form handler
- `logo.png`       → Your company logo (copy from your uploads)
- `Atoz.png`       → Your office building image (copy from your uploads)

## How to Deploy (Step-by-Step)

### Option 1: Shared Hosting (Recommended for beginners)
1. Buy hosting + domain (e.g., Hostinger, GoDaddy, BlueHost)
2. Upload ALL files to the `public_html` folder via cPanel File Manager
3. Make sure PHP is enabled (it is by default on most hosting)
4. Visit your domain — your site is LIVE!

### Option 2: cPanel File Upload
1. Log in to cPanel
2. Go to File Manager → public_html
3. Upload all files
4. Done!

## Things to Customize Before Going Live

### In `index.html`:
- Replace `+91XXXXXXXXXX` with your actual phone number (search and replace all)
- Replace `info@atozonlineservice.com` with your real email
- Update the Google Maps embed with your actual address
- Update social media links (Facebook, Instagram, WhatsApp)

### In `contact.php`:
- Line 12: Change `$to_email` to your actual email address
- Line 14: Change `$whatsapp` to your actual WhatsApp number

### Logo/Images:
- Make sure `logo.png` and `Atoz.png` are in the same folder as `index.html`

## Pages You Can Add Later
- `privacy.html`   → Privacy Policy (linked in footer)
- `terms.html`     → Terms & Conditions (linked in footer)
- `refund.html`    → Refund Policy (linked in footer)

## Contact Form
- The form sends email via PHP `mail()` function
- A backup log is saved in `inquiries.log` in the same folder
- Works on any PHP 7+ hosting

---
Built for A to Z Online Service Pvt Ltd | Garhi Harsaru, Haryana
