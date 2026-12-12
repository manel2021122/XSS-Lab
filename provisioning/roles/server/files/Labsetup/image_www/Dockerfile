FROM handsonsecurity/seed-elgg:original

# The original Elgg is installed inside /var/www/elgg
ARG WWWDir=/var/www/elgg

# We customize the original Elgg program for the XSS lab.
# (1) disable the countermeasure and (2) set up the MySQL database.
# The following files are modified:
COPY elgg/settings.php $WWWDir/elgg-config/
COPY elgg/dropdown.php elgg/text.php elgg/url.php  $WWWDir/vendor/elgg/elgg/views/default/output/
COPY elgg/input.php    $WWWDir/vendor/elgg/elgg/engine/lib/
COPY elgg/ajax.js      $WWWDir/vendor/elgg/elgg/views/default/core/js/

# Enable the XSS site
COPY apache_elgg.conf /etc/apache2/sites-available/
RUN  a2ensite apache_elgg.conf


# Set up the CSP site (for one of the lab tasks) 
COPY csp /var/www/csp
COPY apache_csp.conf   /etc/apache2/sites-available
RUN  a2ensite apache_csp.conf  


# CyberRange-specific flag checks.
# The per-sandbox flags stay in /var/www/lab_private, outside every
# DocumentRoot. The browser only gets lab_flags.js (no flag values) and
# lab_check.php, which releases a flag once the database shows the attack
# took effect.
COPY lab_private /var/www/lab_private
COPY elgg/lab_flags.js elgg/lab_check.php elgg/lab_alert_hook.js elgg/alert-log.php /var/www/elgg/

# Writable store for browser-side evidence (Task 1 alert), outside the DocumentRoot.
RUN mkdir -p /var/www/lab_private/state \
 &&  chown www-data:www-data /var/www/lab_private/state \
 &&  chmod 0750 /var/www/lab_private/state

# Load the alert hook and the flag helper after the page has loaded. The original Elgg
# application remains otherwise unchanged.
# lab_alert_hook.js must load synchronously in <head> so it wraps alert()
# before any script stored in a profile runs.
RUN printf '\n<script src="/lab_alert_hook.js"></script>\n<script src="/lab_flags.js"></script>\n' >> $WWWDir/vendor/elgg/elgg/views/default/page/elements/head.php
