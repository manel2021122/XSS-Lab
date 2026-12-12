# Instructor notes

## Intended student flow

1. Access the SEED attacker machine.
2. Browse to the Elgg application.
3. Log in as Samy and identify a stored-XSS input.
4. Use Alice as the victim for browser-side execution.
5. Read browser-readable cookies.
6. Demonstrate an HTTP request carrying cookie data to a listener the
   student starts on the attacker VM.
7. Observe and reproduce Elgg's friend-add request.
8. Observe and reproduce the profile-update POST.
9. Turn the attack into a DOM-based self-propagating worm.
10. Complete the three-part CSP concept quiz.

## Why APG is used

The important anti-cheating property is not that the task itself is
different for every student. The workflow stays identical, while the
submitted secret values differ per sandbox. A copied answer from another
student therefore fails.

The per-sandbox flags cover Tasks 1–5 (six generated variables:
`task1_flag` … `task6_flag`, with the intentional offset described below).
Task 6 is a three-part CSP concept quiz with **static** answers (`B`, `C`,
`A`); it is not a per-sandbox flag and does not consume a generated
variable. With six generated values per sandbox and 30 sandboxes, the
lab portion of the training has 180 sandbox-specific answer slots.

Flag/answer variable mapping (matches `training.json`
`answer_variable_name`):

| Task | `answer_variable_name` |
|---|---|
| 1 | `task1_flag` |
| 2 | `task2_flag` |
| 3 | `task4_flag` |
| 4 | `task5_flag` |
| 5 | `task6_flag` |
| 6.1–6.3 | none (static answers `B`, `C`, `A`) |

The offset between task number and variable name (`task3` → `task4_flag`,
etc.) is intentional and inherited from the original SEED lab flag
numbering. Do not “fix” it without also updating `lab_check.php` and
`training.json`.

## Hints

The hint penalties are deliberately small compared with the 20-point
total, but enough to distinguish independent solutions from heavily guided
solutions. The sum of hint penalties on any single level is ≤ that
level's `max_score` (platform requirement). The three Task 6 quiz levels
have empty hint arrays.

- Task 1 (max 3): 0.5, 1.0, 1.0 → sum 2.5
- Task 2 (max 7): 0.5, 1.0, 1.0, 1.0 → sum 3.5
- Task 3 (max 3): 0.5, 1.0, 1.0, 0.5 → sum 3.0
- Task 4 (max 3): 0.5, 1.0, 1.0, 0.5 → sum 3.0
- Task 5 (max 2): 0.5, 0.5, 0.5, 0.5 → sum 2.0
- Task 6.1 (max 0.5): no hints
- Task 6.2 (max 0.75): no hints
- Task 6.3 (max 0.75): no hints

## Verification

Before using this with students, allocate one test sandbox and verify:

- `attacker` opens through GUI.
- `www.seed-server.com` resolves from attacker.
- Elgg login works.
- Alice's browser receives the lab cookies.
- The supplied Elgg XSS modifications are active.
- `lab_check.php` returns `"user": "alice"` and the expected `flags` for a
  correctly solved test profile.
- The three Task 6 quiz answers grade correctly (`B`, `C`, `A`).
- APG variables are rendered into the provisioning files.
- The training's generated answer names exactly match the variables in
  `variables.yml` (`task1_flag` … `task6_flag`; no `task7_flag`).

The exact Elgg action URLs/parameters can vary with the Elgg build. The
student task intentionally asks them to discover those values with the
Network panel, which is also the method prescribed by the supplied TP.

## Server-side flag release (updated)

`lab_check.php` runs on the web server and releases flags **only** by
reading server-side state. It never contacts the attacker VM and never
inspects the listener terminal. All checks use the existing
`lab_profile_contains()` helper (which returns true only if **every**
needle is present in the stored profile text):

| Task | Evidence in server-side state | Flag released |
|---|---|---|
| 1 | Samy's profile contains `<script` + `LAB1_XSS_EXECUTED` **and** `alert-log.php` recorded the alert firing in Alice's session on `/profile/samy` | `task1_flag` |
| 2 | Samy's profile contains `<img`, `:5555/?c=`, and `document.cookie` | `task2_flag` |
| 3 | Alice and Samy are friends (`lab_is_friend`) | `task4_flag` |
| 4 | Alice's profile contains `LAB5_PROFILE_UPDATED` | `task5_flag` |
| 5 | Alice's profile contains `<script` and `LAB6_XSS_WORM` | `task6_flag` |

Task 6 is graded by the training platform from the literal quiz answers;
`lab_check.php` does not release a CSP flag. There is no
`lab_progress.php`, no progression-stage table, and no server-side
listener endpoint. CyberRangeCZ controls task progression natively.

Because Task 2's check is text-based, the stored payload must literally
contain the `<img` tag, the `:5555/?c=` listener shape, and the
`document.cookie` reference. The listener receiving the cookie is
instructor-verified evidence that the exploit fired; it does not itself
release the flag.

## Task 2 — instructor verification and cheat detection

Task 2 has two independent pieces of evidence, and the instructor should
check both:

1. **Server-side (automatic):** `lab_check.php` returns `task2_flag` once
   Samy's stored profile contains the required payload strings. This
   proves the payload is in place but **not** that the student ran a
   listener or that a browser ever contacted it.
2. **Listener-side (instructor):** the student's `nc` terminal should show
   a `GET /?c=…` request containing Alice's cookies when Alice views
   Samy's profile. This proves the exploit actually fired.

### How to tell whether the student really used `nc`

The flag alone does **not** prove the student used a listener. A student
can satisfy `lab_check.php` by storing the right text in Samy's profile
without ever starting `nc`. To detect this, the instructor should:

- **Ask the student to show the listener terminal live.** Have them run
  the listener again in front of you and reload Samy's profile as Alice:
  ```bash
  nc -lknv 0.0.0.0 5555
