<?php
// Local test copy: never connect to SMTP or send actual email.
function getMailer() {
    throw new RuntimeException("Email disabled in isolated local testing.");
}
