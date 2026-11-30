# Οδηγός υποστήριξης: XML Feed for Skroutz & BestPrice for WooCommerce

Plugin slug και text domain: `xml-feed-for-skroutz-for-woocommerce`. Έκδοση στον κώδικα: 1.2.4. Ελάχιστα: PHP 7.4, WordPress 6.0, WooCommerce 6.5.0. Δημόσιο πρόσθετο στο wordpress.org (υποστήριξη και μέσω του forum).

Ο κώδικας δεν έχει ελληνικά αρχεία μετάφρασης (`.po`): όλα τα μηνύματα της οθόνης είναι αγγλικά και παρατίθενται αυτολεξεί.

Βασικά σημεία:

- Ρυθμίσεις: **Digital Challenge → Skroutz/BestPrice XML** (απαιτεί `manage_options`), αποθήκευση από `options.php`.
- Αρχεία feed: `wp-content/uploads/dc-export-feeds/<feed_type>.xml` και `<feed_type>.xml.zip` (το `skroutz` είναι ο προεπιλεγμένος τύπος). Το όνομα φακέλου και αρχείου αλλάζει από developer με φίλτρα.
- Logs: WooCommerce → Status → Logs (πηγές στον πίνακα παρακάτω).
- Action Scheduler: ομάδα `dicha_feeds_generation`, hooks `dicha_skroutz_feed_generation` και `dicha_skroutz_feed_monitor`.

## Συμπτώματα, αιτίες, έλεγχοι, λύσεις

### Το κουμπί "Update XML feed" δείχνει "A feed generation is already running"

- Αιτίες, με σειρά πιθανότητας: (1) τρέχει πράγματι άλλη δημιουργία του ίδιου τύπου (προγραμματισμένη, server cron, WP-CLI ή άλλος χρήστης), (2) μια προηγούμενη δημιουργία διακόπηκε (crash, timeout, memory) και άφησε το lock.
- Έλεγχος: στο WooCommerce → Status → Scheduled Actions, ομάδα `dicha_feeds_generation`, δες αν υπάρχει action `in-progress`. Στο log με source `xml-feed-for-skroutz-for-woocommerce` ψάξε τη γραμμή `XML generation skipped for feed type <type>: another generation is already running.` (γράφεται μόνο αν το Log level δεν είναι "No logging"). Το lock είναι η option `dicha_skroutz_feed_generation_lock_<feed_type>` (τιμή `timestamp:token`).
- Λύση: περίμενε. Το lock θεωρείται ληγμένο μετά από 30 λεπτά (1800 s) και την επόμενη προσπάθεια το αναλαμβάνει αυτόματα. Μόνο developer σβήνει την option του lock, και μόνο αν είναι βέβαιο ότι δεν τρέχει τίποτα.
- Κλιμάκωση: αν επανέρχεται συνεχώς, ελέγχεις memory limit και PHP errors και μετά developer.

### Το server cron script τερματίζει με exit code 1

- Το `includes/dicha-skroutz-feed-create-cron.php` τυπώνει `A feed generation is already running. Please try again in a few minutes.` και βγαίνει με κωδικό 1 όταν τρέχει ήδη δημιουργία του ίδιου τύπου. Δεν είναι σφάλμα του script.
- Έλεγχος: επικαλύπτονται δύο cron jobs, ή το server cron με το WP Cron schedule. Λύση: άφησε μόνο ένα, ή βάλε "No WP Cron" όταν υπάρχει server cron. Αν ο κωδικός 1 εμφανίζεται σπάνια, αγνόησέ τον.
- Αν το script τυπώνει `Error: Could not locate wp-load.php. Ensure the WordPress root folder is accessible.`, η διαδρομή ή τα δικαιώματα του hosting είναι λάθος. Το script δουλεύει μόνο από γραμμή εντολών (αλλιώς: `Nice try, but this script can only be run from the command line.`).

### Το feed δεν ανανεώνεται αυτόματα

- Αιτίες: WP Cron schedule σε "No WP Cron" χωρίς server cron, το WP Cron δεν τρέχει (χαμηλή επισκεψιμότητα, `DISABLE_WP_CRON`), πρόβλημα Action Scheduler.
- Έλεγχος: option `dicha_skroutz_feed_cron` (πίνακας `h`, `m`), Scheduled Actions για `dicha_skroutz_feed_generation`, **Last XML feed generated at:** στη σελίδα ρυθμίσεων (option `dicha_skroutz_feed_last_run`, UTC timestamp).
- Λύση: η αποθήκευση των ρυθμίσεων (ή αλλαγή της option `dicha_skroutz_feed_cron` από WP-CLI) ξαναπρογραμματίζει το action. Για μεγάλα καταστήματα προτείνεται server cron. Όταν το monitor είναι ενεργό και το feed δεν έχει ανανεωθεί πάνω από το όριο, το πρόσθετο προσπαθεί μόνο του να ξαναπρογραμματίσει το action.

### "XML feed generation failed. Enable and then check plugin logs for more details."

- Αιτίες: αδυναμία δημιουργίας φακέλου `uploads/dc-export-feeds`, αδυναμία εγγραφής ή μετονομασίας αρχείου (δικαιώματα, χώρος), τελείωσε η μνήμη.
- Έλεγχος: Log level "Basic logging" ή "Full logging", νέα δημιουργία, και στο log με source `xml-feed-for-skroutz-for-woocommerce-<HHMM>` η γραμμή `XML file generation failed. Errors: ...` με ένα από:
  - `Could not create folder <path> inside /uploads/`
  - `Could not create the file: <path>`
  - `Could not create the file: <path>.zip`
- Λύση: δικαιώματα φακέλου uploads, ελεύθερος χώρος, memory limit (ελάχιστο 256MB, προτείνεται 512MB+). Το αρχείο γράφεται πρώτα σε προσωρινό αρχείο και μετονομάζεται, οπότε το προηγούμενο feed μένει άθικτο όταν αποτύχει.
- Κλιμάκωση: αν δεν βρίσκεται αιτία στα logs, developer.

### Προϊόν λείπει από το feed

Σειρά ελέγχου:

1. Δεν είναι δημοσιευμένο, δεν είναι ορατό στον κατάλογο, είναι εικονικό ή ψηφιακό, ή δεν είναι simple/variable.
2. **Έχει κωδικό πρόσβασης (password-protected).** Από αυτό το branch τέτοια προϊόντα εξαιρούνται πάντα (`has_password => false` στο query). Επαναφορά μόνο από developer με το φίλτρο `dicha_skroutz_feed_product_query_args`.
3. Δεν είναι σε απόθεμα, ή είναι σε backorder και το "Include products on backorder" είναι κλειστό.
4. Εξαιρείται από το "Product categories filter" ή "Product tags filter" (mode Exclude/Include).
5. Διαθεσιμότητα "Hide from XML" (τιμή `5`).
6. Σφάλμα δεδομένων. Με Log level "Full logging", το log έχει `Product nodes with errors:` και λίστα. Κωδικοί:

| Κωδικός | Μήνυμα | Σημασία |
|---|---|---|
| 10-1 | Η κατάσταση αποθέματος της παραλλαγής είναι εξαντλημένη | Παραλλαγή εκτός αποθέματος (δεν γράφεται στο log) |
| 10-2 | Τα προϊόντα σε λίστα αναμονής (backorder) εξαιρούνται από το XML βάσει ρυθμίσεων | Backorder εξαιρείται (δεν γράφεται στο log) |
| 10-4 | Η παραλλαγή έχει εξαιρεθεί λόγω του φίλτρου `dicha_skroutz_feed_exclude_variation_from_xml` | Εξαίρεση από custom κώδικα |
| 20 | Μη έγκυρη τιμή διαθεσιμότητας | Η διαθεσιμότητα δεν είναι από τη λίστα |
| 30 | Η τιμή προϊόντος πρέπει να είναι μεγαλύτερη του 0. | Τιμή 0 ή κενή |
| 40 | Προϊόν χωρίς εικόνα. | Χωρίς εικόνα |
| 50 | Προϊόν χωρίς κατηγορία. | Χωρίς κατηγορία |
| 60 | Απόκρυψη από το XML λόγω ρύθμισης | Διαθεσιμότητα "Hide from XML" |
| 80-1 | Product skipped due to "Any" variations | Παραλλαγή με "Any" τιμή χαρακτηριστικού |
| 80-2 | All "size" variations nodes have errors or are hidden from XML | Όλες οι παραλλαγές μεγέθους έχουν σφάλμα |
| 80-3 | Product variation data has critical errors. Check your product. | Κρίσιμο σφάλμα στις παραλλαγές |
| 90-1 | Η μέθοδος `skroutz_get_quantity` δεν πρέπει να καλείται σε WC_Product_Variable objects | Εσωτερικό σφάλμα (developer) |

Τα ελληνικά μηνύματα είναι δεδομένα του κώδικα και δεν μεταφράζονται.

### Η διαθεσιμότητα που έβαλε ο πελάτης δεν αποθηκεύεται

- Αιτία: από αυτό το branch αποθηκεύονται μόνο οι τιμές `1`, `2`, `2.5`, `3`, `3.5`, `4`, `5` (και κενό = "Default availability", που σβήνει το meta). Άγνωστη τιμή (π.χ. από εξωτερικό script ή import) αγνοείται σιωπηλά και μένει η προηγούμενη. Ισχύει για product edit, variation, quick edit και bulk edit.
- Έλεγχος: meta `dicha_skroutz_feed_custom_availability` του προϊόντος. Λύση: χρήση τιμής της λίστας. Κλιμάκωση σε developer αν ο import χρησιμοποιεί άλλες τιμές.

### Το feed έχει παλιά τιμή ή λάθος δεδομένα

- Έλεγχος: **Last XML feed generated at:**. Έλεγχος αν το προϊόν έχει "Skroutz Price" (meta `dicha_skroutz_feed_price`, δεν επηρεάζεται από το Global Price Increase), ή custom φίλτρα από developer (π.χ. `dicha_skroutz_feed_custom_price`).
- Λύση: πάτημα "Update XML feed". Αν το Skroutz κρατά παλιά δεδομένα, είναι ζήτημα της πλευράς του.

### Χρήστης δεν βλέπει ή δεν μπορεί να πατήσει το κουμπί

- Η σελίδα και η δημιουργία με το χέρι απαιτούν `manage_options` (administrator). Χωρίς αυτό: `You are not allowed to generate the XML feed.` (HTTP 403). Αν η σελίδα έμεινε ανοιχτή πολύ ώρα, το nonce `dicha_skroutz_feed_create_feed` λήγει και το WordPress δείχνει δικό του μήνυμα: ξαναφόρτωση της σελίδας.
- Λύση: ο πελάτης χρησιμοποιεί λογαριασμό administrator. Δεν δίνουμε δικαιώματα για να παρακαμφθεί ο έλεγχος.

### Save Changes: "Nothing was saved: the form has more fields than the server accepts..."

- Αιτία: το PHP `max_input_vars` (προεπιλογή 1000) κόβει τα τελευταία πεδία του POST. Συμβαίνει όταν είναι επιλεγμένες περίπου 970+ κατηγορίες ή ετικέτες στα φίλτρα. Η φόρμα στέλνει ως τελευταίο πεδίο το κρυφό `dicha_skroutz_feed_form_complete` = `1`. Αν λείπει στο POST του `options.php`, κάθε sanitizer επιστρέφει την αποθηκευμένη τιμή, οπότε **δεν αλλάζει (ούτε σβήνεται) καμία ρύθμιση**, και βγαίνει το σφάλμα με την τρέχουσα τιμή του `max_input_vars`.
- Έλεγχος: η τιμή που γράφει το μήνυμα (`ini_get( 'max_input_vars' )`). `wp option get` των options δείχνει τις προηγούμενες τιμές.
- Λύση: ο πελάτης επιλέγει λιγότερους όρους (π.χ. Include αντί Exclude), ή το hosting ανεβάζει το `max_input_vars` στο 5000. Το πρόσθετο δεν το παρακάμπτει.
- Ισχύει μόνο για τη φόρμα. WP-CLI, κώδικας ή cron δεν επηρεάζονται.
- Κλιμάκωση: αν το σφάλμα βγαίνει με λίγες επιλογές, developer (πιθανό firewall/WAF που κόβει το POST).

### Οι ρυθμίσεις δεν αποθηκεύονται ή ο προγραμματισμός δεν αλλάζει

- Η φόρμα αποθηκεύεται από το `wp-admin/options.php` (option group `dicha_skroutz_feed_option_group`, capability `manage_options`, nonce του WordPress). Δεν υπάρχει πια `admin-post.php?action=save_settings`.
- Αιτίες: λήξη nonce (το WordPress δείχνει δικό του μήνυμα, ξαναφόρτωση σελίδας), λογαριασμός χωρίς `manage_options`, το σφάλμα `max_input_vars` παραπάνω, ή security plugin/WAF που μπλοκάρει το `options.php`.
- Άγνωστη τιμή σε επιλογή (π.χ. `log_level`, `description`, `availability`) αγνοείται και μένει η αποθηκευμένη. Σε λίστες και checkboxes, αν δεν σταλεί τίποτα, αποθηκεύεται κενό (σωστό για ξετσεκαρισμένο checkbox ή άδεια λίστα).
- Έλεγχος προγραμματισμού: Scheduled Actions, ομάδα `dicha_feeds_generation`. Με "Every 6 hours" και λεπτό 45 υπάρχει ένα pending `dicha_skroutz_feed_generation` με schedule `45 */6 * * *`. Με "No WP Cron" κανένα.

### Δεν ήρθε email alert

- Έλεγχος: "Enable Generation Monitor" ενεργό (`dicha_skroutz_feed_monitor_enabled`), έγκυρο email (`dicha_skroutz_feed_monitor_email`), action `dicha_skroutz_feed_monitor` προγραμματισμένο ωριαία, λειτουργία `wp_mail` του site. Η ειδοποίηση στέλνεται όταν το feed δεν έχει ανανεωθεί πάνω από 4 ώρες (φίλτρο `dicha_skroutz_feed_max_hours_before_alert`), μία φορά και μετά κάθε 24 ώρες. Όταν αποκατασταθεί, στέλνεται μήνυμα αποκατάστασης.

## Μηνύματα, σφάλματα και logs αυτολεξεί

### Ειδοποιήσεις στη σελίδα ρυθμίσεων

| Μήνυμα | Πότε | Σημασία |
|---|---|---|
| `Settings saved.` | Μετά το Save Changes (μήνυμα του WordPress μέσω `settings_errors()`, μία φορά) | Επιτυχία |
| `Nothing was saved: the form has more fields than the server accepts in one request (max_input_vars is <n>). Ask your host to raise max_input_vars, or select fewer categories and tags.` | Save Changes με κομμένο POST (settings error code `dicha_skroutz_feed_form_truncated`, τύπος error) | Δεν αποθηκεύτηκε τίποτα. Βλ. τα συμπτώματα |
| `XML feed was generated successfully!` + σύνδεσμος `View XML` | `feed_success=1` | Επιτυχία. Τα τρία μηνύματα αυτού του πίνακα για το feed εμφανίζονται μόνο αν το URL έχει και το έγκυρο `dicha_skroutz_feed_notice` (nonce του action `dicha_skroutz_feed_feed_result`): ένα `feed_success=1` γραμμένο με το χέρι δεν δείχνει τίποτα |
| `A feed generation is already running. Please try again in a few minutes.` | `feed_success=2` (notice-warning) | Τρέχει ήδη δημιουργία του ίδιου τύπου feed |
| `XML feed generation failed. Enable and then check plugin logs for more details.` | `feed_success=0` (notice-error) | Αποτυχία, δες logs |
| `You are not allowed to generate the XML feed.` | HTTP 403 | Ο χρήστης δεν έχει `manage_options` |

### WP-CLI

Εντολή: `wp dicha-skroutz-xml generate --type=skroutz`.

- Επιτυχία: `XML file generated successfully for '<type>'.`
- Lock (error): `A feed generation is already running. Please try again in a few minutes.`
- Άλλη αποτυχία (error): `Failed to generate XML file.`

### Server cron script

`includes/dicha-skroutz-feed-create-cron.php` (προαιρετικό `--type=<type>`).

- Επιτυχία: `XML file generated successfully for '<type>'.`
- Lock: `A feed generation is already running. Please try again in a few minutes.` και exit code 1.
- `Error: Could not locate wp-load.php. Ensure the WordPress root folder is accessible.`
- `Nice try, but this script can only be run from the command line.`

### Logs (WooCommerce → Status → Logs)

Το Log level (`dicha_skroutz_feed_log_level`): `disabled` = δεν γράφεται τίποτα, `minimal` (προεπιλογή) = πληροφορίες δημιουργίας, `full` = και τα προϊόντα με σφάλματα.

| Source | Επίπεδο | Μήνυμα |
|---|---|---|
| `xml-feed-for-skroutz-for-woocommerce` | warning | `XML generation skipped for feed type <type>: another generation is already running.` |
| `xml-feed-for-skroutz-for-woocommerce-<HHMM>` | critical | `XML file generation failed. Errors: <λίστα>` |
| ίδιο | info | `XML generation started for feed type: <type>` |
| ίδιο | info | `XML creation start time: <d-m-Y H:i:s>` |
| ίδιο | info | `XML generation duration: <m> minutes and <s> seconds` |
| ίδιο | info | `Full script execution duration: <m> minutes and <s> seconds` |
| ίδιο | info | `Peak memory usage: <n> MB` |
| ίδιο | info | `Max memory limit: <n> MB` |
| ίδιο (μόνο full) | notice | `Product nodes with errors:` και η λίστα |
| `xml-feed-for-skroutz-for-woocommerce-generation-alert` | alert | `Possible error in Skroutz XML generation process. Last time generated: <time>` |
| ίδιο | info | `The Skroutz XML file generation was successful and is back on schedule. Last time generated: <time>` |

Το alert source γράφεται όταν τρέχει ο έλεγχος του monitor και το Log level δεν είναι `disabled`. Email: θέμα `Alert about Skroutz XML generation at <site> (<D d-m-Y>)`, κείμενο ίδιο με τα δύο μηνύματα του alert source.

## Ποιος άλλαξε μια ρύθμιση (change log)

Κάθε αλλαγή των 20 options των ρυθμίσεων καταγράφεται στην option `dicha_skroutz_feed_change_log` (χωρίς autoload), μόνο από την έκδοση που την έφερε και μετά. Δεν έχει οθόνη. Δεν γράφεται όταν η τιμή δεν αλλάζει (δύο φορές Save Changes χωρίς αλλαγή = καμία εγγραφή). Δεν επαναφέρει τιμές, μόνο ενημερώνει.

- Έλεγχος (WP-CLI): `wp option get dicha_skroutz_feed_change_log --format=json`. Πρώτη η πιο πρόσφατη εγγραφή. Κρατούνται οι τελευταίες **100** εγγραφές, οι παλαιότερες σβήνονται. Αν η option λείπει, δεν έχει γίνει αλλαγή από την ενημέρωση και μετά.
- Πεδία εγγραφής: `id`, `time` (Unix timestamp, UTC), `user_id` και `user_login` (ο χρήστης που έκανε την αλλαγή. `0` και κενό όταν δεν υπάρχει χρήστης, π.χ. WP-CLI ή cron), `via` (από πού), `option` (η option που άλλαξε), `changes` (λίστα) και `reason` (κενό, γεμίζει μόνο για AI ability).
- Τιμές του `via`: `admin` (σελίδα ρυθμίσεων ή άλλη οθόνη διαχείρισης), `cli` (WP-CLI), `cron` (προγραμματισμένη εργασία), `rest`, `ajax`, `ability` (AI assistant), `code` (άλλο πρόσθετο ή κώδικας).
- Κάθε στοιχείο του `changes` έχει `setting` (το id της ρύθμισης, π.χ. `log_level`, `cron_hours`, `cron_minute`, `monitor_email`) και `before` / `after`. Η αλλαγή του προγράμματος δίνει μία εγγραφή με δύο στοιχεία (`cron_hours`, `cron_minute`). Στην πρώτη αποθήκευση μιας option το `before` είναι `null`.
- Αντί για `before` / `after` μπορεί να υπάρχει `hidden`: `too_large` (τιμή πάνω από 1000 bytes, π.χ. λίστα με πολλές κατηγορίες: φαίνεται ότι άλλαξε, όχι το τι), `unregistered` (κλειδί που δεν γνωρίζει το πρόσθετο), `secret` (σήμερα καμία ρύθμιση δεν είναι μυστική).
- Το log δείχνει ποιος, πότε και από πού, όχι αν η αλλαγή ήταν σωστή. Κρατά τις τιμές όπως είναι στη ρύθμιση, μαζί με το email του monitor και το `user_login`: μην το επικολλάς σε δημόσιο φόρουμ.
- Δεν καταγράφονται: `dicha_skroutz_feed_last_run`, `_last_alert_time`, `_generation_lock_*` (δεν είναι ρυθμίσεις) και τα meta προϊόντων (EAN, διαθεσιμότητα, Skroutz Price).
- Απεγκατάσταση: το log σβήνεται μαζί με τις υπόλοιπες options.
- Κλιμάκωση: αν μια αλλαγή που περιμένεις δεν φαίνεται, ή το `via` δεν ταιριάζει με όσα λέει ο πελάτης, developer.

## Ρυθμίσεις

Όλες στη σελίδα **Digital Challenge → Skroutz/BestPrice XML**. Αποθηκεύονται από το `options.php` και κάθε option έχει δικό της sanitizer. Αποθηκεύονται χωρίς autoload.

Autoload: το φίλτρο `wp_default_autoload_value` (WordPress 6.6+) δίνει `auto-off` στις 20 options όταν δημιουργούνται, από οποιοδήποτε αίτημα (και WP-CLI, cron, REST). Σε WordPress 6.0 έως 6.5 το φίλτρο δεν υπάρχει και μια option που δημιουργείται πρώτη φορά από τη φόρμα μπορεί να φορτώνεται αυτόματα (μικρές τιμές, χωρίς πρακτικό πρόβλημα). Όσες είναι ήδη αποθηκευμένες με `off`/`no` δεν αλλάζουν. Έλεγχος: `SELECT autoload FROM wp_options WHERE option_name = '<option>'`.

Οι sanitizers τρέχουν μόνο όταν αποθηκεύεις από τη φόρμα. Αλλαγή με `wp option update`, κώδικα ή REST γράφει την τιμή όπως δόθηκε, χωρίς έλεγχο.

| Όνομα στην οθόνη | Option | Τιμές | Προεπιλογή | Αποτέλεσμα |
|---|---|---|---|---|
| WP Cron Schedule | `dicha_skroutz_feed_cron` | πίνακας `h` (κενό, 1, 2, 3, 4, 6, 8, 12, 24) και `m` (0-59) | `h` κενό, `m` 50 | Προγραμματίζει το `dicha_skroutz_feed_generation`. Κενό `h` = "No WP Cron". |
| Manufacturer | `dicha_skroutz_feed_manufacturer` | πίνακας slugs χαρακτηριστικών ή ταξινομιών μαρκών | κενό | Πηγή κατασκευαστή. Αν δεν υπάρχει τιμή, "OEM". |
| Color | `dicha_skroutz_feed_color` | πίνακας slugs | κενό | Πεδίο χρώματος |
| Sizes for Variations | `dicha_skroutz_feed_size` | πίνακας slugs | κενό | Ομαδοποίηση παραλλαγών μεγέθους |
| Default size if missing | `dicha_skroutz_feed_size_default_one_size` | `yes` ή κενό | `no` | Βάζει "One Size" όταν λείπει |
| Default Availability | `dicha_skroutz_feed_availability` | `1`, `2`, `2.5`, `3`, `3.5`, `4`, `5` | καμία αποθηκευμένη | Διαθεσιμότητα όταν το προϊόν δεν έχει δική του |
| Include products on backorder | `dicha_skroutz_feed_include_backorders` | `yes` ή κενό | `no` | Backorder μπαίνει στο feed |
| Attributes in Product name | `dicha_skroutz_feed_title_attributes` | πίνακας slugs | κενό | Προστίθενται στον τίτλο |
| Description to display | `dicha_skroutz_feed_description` | `short`, `long` | `short` | Ποια περιγραφή. Η άλλη είναι εφεδρική. |
| Global Price Increase (%) | `dicha_skroutz_feed_global_markup` | αριθμός, min 0 | κενό | Αύξηση τιμών (όχι σε προϊόντα με Skroutz Price) |
| EAN/Barcode field | `dicha_skroutz_feed_enable_ean_field` | `yes` ή κενό | `no` σε WooCommerce 9.2+, αλλιώς `yes` | Προσθέτει δικό πεδίο EAN |
| Product categories filter, mode | `dicha_skroutz_feed_filter_categories`, `dicha_skroutz_incl_excl_mode_categories` | term IDs, mode `0` Exclude ή `1` Include | κενό | Φίλτρο κατηγοριών |
| Product tags filter, mode | `dicha_skroutz_feed_filter_tags`, `dicha_skroutz_incl_excl_mode_tags` | term IDs, mode `0` ή `1` | κενό | Φίλτρο ετικετών |
| Fixed Shipping Cost | `dicha_skroutz_feed_shipping_cost` | αριθμός | κενό | Σταθερό κόστος αποστολής |
| Free Shipping over | `dicha_skroutz_feed_free_shipping` | αριθμός | κενό | Όριο δωρεάν αποστολής |
| Log level | `dicha_skroutz_feed_log_level` | `disabled`, `minimal`, `full` | `minimal` | Βλ. Logs |
| Enable Generation Monitor | `dicha_skroutz_feed_monitor_enabled` | `yes` ή κενό | κλειστό | Ενεργοποιεί το ωριαίο `dicha_skroutz_feed_monitor` |
| Email Address to Notify | `dicha_skroutz_feed_monitor_email` | ένα email | κενό | Παραλήπτης alert |

Εσωτερικές options (όχι από οθόνη): `dicha_skroutz_feed_last_run` (UTC timestamp τελευταίας επιτυχίας), `dicha_skroutz_feed_last_alert_time`, `dicha_skroutz_feed_generation_lock_<feed_type>`.

Meta ανά προϊόν ή παραλλαγή: `dicha_skroutz_feed_custom_availability` (πεδίο "Skroutz/BestPrice Availability" στην καρτέλα "Export Feeds"), `dicha_skroutz_feed_ean_barcode` ("EAN/Barcode"), `dicha_skroutz_feed_price` ("Skroutz Price").

Τιμές διαθεσιμότητας: `1` Available, `2` Available from 1 to 3 days, `2.5` Available from 4 to 6 days, `3` Available from 4 to 10 days (Deprecated), `3.5` Available up to 12 days, `4` Available up to 30 days (Deprecated), `5` Hide from XML. Στο XML γράφονται τα ελληνικά κείμενα του Skroutz.

## Όρια και γνωστή συμπεριφορά

- Μία δημιουργία ανά τύπο feed τη φορά (lock ανά τύπο). Οι τύποι `skroutz` και `bestprice` μπορούν να τρέχουν παράλληλα. Το lock λήγει μετά από 30 λεπτά.
- Το feed γράφεται ατομικά (προσωρινό αρχείο και μετονομασία): το Skroutz ή το BestPrice δεν κατεβάζουν ποτέ μισό αρχείο. Το zip δημιουργείται όταν υπάρχει `ZipArchive` (φίλτρο `dicha_skroutz_feed_zip_xml` για απενεργοποίηση).
- Μόνο simple και variable προϊόντα, όχι εικονικά ή ψηφιακά, όχι password-protected.
- Η ώρα του cron schedule υπολογίζεται σε UTC.
- Ο προγραμματισμός (`dicha_skroutz_feed_generation`, `dicha_skroutz_feed_monitor`) ακολουθεί τις options `dicha_skroutz_feed_cron` και `dicha_skroutz_feed_monitor_enabled` από όπου κι αν αλλάξουν (φόρμα, `wp option update`/`add`, κώδικας). Η αποθήκευση της φόρμας ξαναστήνει το cron action ακόμα κι αν η τιμή δεν άλλαξε (επαναφέρει ακυρωμένο action). Τιμή του `dicha_skroutz_feed_cron` που δεν είναι πίνακας με κλειδί `h` αφήνει τον προγραμματισμό όπως είναι. `wp option update dicha_skroutz_feed_monitor_enabled yes` προγραμματίζει το ωριαίο monitor, με κενή τιμή το αφαιρεί.
- Τα φίλτρα κατηγοριών και ετικετών τυπώνουν στη σελίδα όλους τους όρους (έως 20000 ανά ταξινομία, 2 queries). Όροι αποθηκευμένοι πάνω από το όριο εμφανίζονται επιπλέον ως επιλεγμένοι. Με χιλιάδες όρους η σελίδα ανοίγει αργά (η αναζήτηση AJAX εκκρεμεί, βλ. Follow-ups του spec 003).
- Το WP Cron δεν είναι αξιόπιστο σε χαμηλή επισκεψιμότητα.
- Απεγκατάσταση: σβήνει όλες τις options του πρόσθετου (και το change log) και τα προγραμματισμένα actions. Δεν σβήνει meta προϊόντων (EAN, διαθεσιμότητα, Skroutz Price) ούτε τα αρχεία feed στο `uploads/dc-export-feeds/`. Δεν υπάρχει ρύθμιση "Delete all data".
- Το feed έχει δημόσιο URL (το χρειάζεται το Skroutz).
- Δεν υπάρχει ελληνική μετάφραση στον κώδικα.

## Ικανότητες AI (AI abilities)

Το πρόσθετο **δεν έχει ακόμα AI abilities** (pattern DCP-020 σε εκκρεμότητα, δες `docs/decisions.md`). Δεν υπάρχουν επίπεδα πρόσβασης (`dicha_skroutz_feed_agent_access`), ούτε οι πέντε κοινές ικανότητες, ούτε custom, ούτε `list-setting-changes` (DCP-019, ίδια εκκρεμότητα). Οι αλλαγές ρυθμίσεων καταγράφονται ήδη στο change log (βλ. "Ποιος άλλαξε μια ρύθμιση"), αλλά το `list-setting-changes` έρχεται με τις abilities. Ένας AI agent δεν μπορεί να αλλάξει ρυθμίσεις του πρόσθετου μέσω ability. Όταν προστεθούν, το κεφάλαιο θα συμπληρωθεί.

## Τι χρειάζεται πάντα άνθρωπο

- Διαπιστευτήρια, πρόσβαση σε hosting ή cPanel/Plesk για server cron.
- Σβήσιμο του lock option σε παραγωγικό site ή οποιαδήποτε αλλαγή απευθείας στη βάση.
- Επαναφορά password-protected προϊόντων στο feed (φίλτρο, κώδικας).
- Αλλαγή των φίλτρων ή του custom κώδικα του feed.
- Υποβολή του feed στο Skroutz ή BestPrice και κάθε επικοινωνία μαζί τους.
- Οτιδήποτε μη αναστρέψιμο: απεγκατάσταση πρόσθετου, σβήσιμο αρχείων feed ή meta προϊόντων.
