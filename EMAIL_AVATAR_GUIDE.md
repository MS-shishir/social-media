# How to Set a Sender Profile Picture (Avatar)

Email clients like Gmail, Outlook, and Apple Mail do not allow setting a profile picture using HTML code or CSS inside the email template for security reasons. Instead, they fetch the avatar based on the **Sender Email Address**.

Follow these steps to show the **KinFolk Logo** as your sender avatar:

## Method 1: Using Gravatar (Recommended)

Gravatar is the industry standard for email avatars used by several email clients and services.

1.  Go to [Gravatar.com](https://en.gravatar.com/).
2.  Create an account using your sender email: `mail@app.com` (or whatever address you use in `.env`).
3.  Upload the **KinFolk Logo**.
4.  Within 24-48 hours, Gmail and other clients will start showing that logo next to your emails.

## Method 2: Using a Google Account (For Gmail Users)

If most of your users use Gmail, this is the most effective way:

1.  Create a Google Account for your sender email (e.g., `mail@app.com`).
2.  Log in and set the profile picture to the KinFolk Logo.
3.  All Gmail recipients will immediately see the logo when they receive your emails.

## Method 3: BIMI (For Enterprise/Large Scale)

**Brand Indicators for Message Identification (BIMI)** is a professional standard that shows your logo with a "verified" checkmark.

1.  Set up **SPF**, **DKIM**, and **DMARC** for your domain (`api.mdshishir.com`).
2.  Create an SVG version of your logo.
3.  Update your DNS records to include the BIMI record.
    > [!NOTE]
    > This method usually requires a Trademarked logo and a VMC certificate for the checkmark.

---

### Implementation Check

In your Laravel `.env`, ensure these are set correctly:

```env
MAIL_FROM_ADDRESS="mail@app.com"
MAIL_FROM_NAME="KinFolk"
```

The email clients will look for the profile picture associated with `mail@app.com`.
