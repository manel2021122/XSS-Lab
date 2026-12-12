# CyberRangeCZ — SEED XSS / Elgg Security Lab

This repository is a CyberRangeCZ sandbox definition + linear training
definition adapted from the supplied SEED Labs Cross-Site Scripting Attack
Lab PDF and the supplied `library-junior-hacker` CyberRange scenario.

## Topology

- `attacker`: SEED Linux, `m1.medium`, user-accessible.
- `web-server`: SEED Linux, `m1.medium`, on a hidden target network.
- `router`: Debian router node.
- Elgg + MySQL run as Docker containers on `web-server`.
- HTTP port 80 from the Elgg container is published on `web-server`.

The attacker reaches the web application at:

`http://www.seed-server.com`

The provisioning adds the required `/etc/hosts` entries.

## 30-student anti-cheating design

The training is an APG training. `variables.yml` defines six generated
variables used by the graded lab tasks:

- `task1_flag`
- `task2_flag`
- `task4_flag`
- `task5_flag`
- `task6_flag`

Task 6 is a three-part CSP concept quiz with **static** answers (see
below). It is not a per-sandbox flag task, and no `task7_flag` is
generated. This is intentional: the quiz checks understanding of CSP
concepts that do not depend on the sandbox.

For the six per-sandbox flags, CyberRangeCZ generates a different value
for each sandbox and stores the answers for that sandbox. A pool of 30
sandboxes therefore gives each of the 30 trainees a different six-flag
answer set for the lab tasks.

Create a pool with **30 sandboxes** for a 30-student session.

## Marking: 20/20

| Task | Topic | Points | Answer source |
|---|---|---:|---|
| 1 | Stored XSS execution | 3 | per-sandbox `task1_flag` |
| 2 | Cookie theft via `<img>` to attacker listener | 7 | per-sandbox `task2_flag` |
| 3 | Forged friend request | 3 | per-sandbox `task4_flag` |
| 4 | Profile modification | 3 | per-sandbox `task5_flag` |
| 5 | Self-propagating DOM worm | 2 | per-sandbox `task6_flag` |
| 6 | CSP concept quiz (6.1–6.3) | 2 | static answers (`B`, `C`, `A`) |
| **Total** | | **20** | |

Flag/answer variable mapping (matches `training.json`
`answer_variable_name`):

| Task | `answer_variable_name` |
|---|---|
| 1 | `task1_flag` |
| 2 | `task2_flag` |
| 3 | `task4_flag` |
| 4 | `task5_flag` |
| 5 | `task6_flag` |
| 6.1 | *(none — static answer `B`)* |
| 6.2 | *(none — static answer `C`)* |
| 6.3 | *(none — static answer `A`)* |

The offset between task number and variable name (`task3` → `task4_flag`,
etc.) is intentional and inherited from the original SEED lab flag
numbering. Do not “fix” it without also updating `lab_check.php` and
`training.json`.

Hints use penalties between **-0.5 and -1.5 points**, and the sum of
hints on any single level is ≤ that level's `max_score` (platform
requirement: “Sum of hints penalties cannot be greater than maximal score
of the training level”). The three quiz levels have empty hint arrays.

The normal CyberRangeCZ solution button remains available to the
instructor; revealing a solution is configured as a full-level penalty.

## Verification model

`lab_check.php` runs on the `web-server` and releases flags **only** by
reading server-side state. It never contacts the attacker VM and never
inspects the listener terminal. The instructor independently verifies the
listener output for Task 2 as part of the assessment.

Per-task evidence used by `lab_check.php` (all via the existing
`lab_profile_contains()` helper, which returns true only if **every**
needle is present in the stored profile text):

| Task | Evidence in server-side state |
|---|---|
| 1 | Samy's profile contains `<script` + `LAB1_XSS_EXECUTED` **and** `alert-log.php` recorded the alert firing in Alice's session on `/profile/samy` |
| 2 | Samy's profile contains `<img`, `:5555/?c=`, and `document.cookie` |
| 3 | Alice and Samy are friends (`lab_is_friend`) |
| 4 | Alice's profile contains `LAB5_PROFILE_UPDATED` |
| 5 | Alice's profile contains `<script` and `LAB6_XSS_WORM` |

Task 6 is graded by the training platform from the literal quiz answers;
`lab_check.php` does not release a CSP flag.

Because Task 2's check is **text-based**, the stored payload must literally
contain the `<img` tag, the `:5555/?c=` listener shape, and the
`document.cookie` reference. The listener receiving the cookie is
instructor-verified evidence that the exploit fired; it does not itself
release the flag. **The answer to submit for Task 2 is the flag shown on
the page, not the cookie string.**

## Task 6 — CSP concept quiz

Task 6 is three short multiple-choice questions (6.1, 6.2, 6.3) worth
0.5 + 0.75 + 0.75 = 2 points. The answers are static (`B`, `C`, `A`) and
the same for every sandbox; they check understanding of CSP purpose,
nonces, and trusted script origins. They do not use a browser exercise or
`example32c.com`, and they do not consume a per-sandbox flag.

If a graded, browser-based CSP exercise is desired in a future revision,
it should replace these three levels and reintroduce a generated
`task7_flag` released by the CSP page's own endpoint.

## Updated progression and cookie-theft demonstration

CyberRangeCZ controls task progression natively. This package does not
create or use `lab_progress.php`, a progression-stage table, or a
server-side listener endpoint.

Task 2 is a **real cookie-exfiltration demonstration**, run only inside
the isolated lab:

- The student starts a listener on the **attacker VM** (e.g.
  `nc -lknv 0.0.0.0 5555`).
- A stored `<img>`/`document.write` payload in Samy's profile makes
  Alice's browser send her cookies to that listener when she views the
  profile.
- The listener output is verified by the instructor.
- Independently, `lab_check.php` releases `task2_flag` when Samy's stored
  profile contains the expected payload strings.

No credential is transmitted to any system outside the lab VMs; all
activity stays on the isolated CyberRange network.

## Deployment

1. Create/push this directory as a Git repository.
2. Register the repository as a CyberRangeCZ Sandbox Definition.
3. Allocate a pool of 30 sandboxes.
4. Register/upload `training.json` as a Linear Training Definition.
5. Enable APG / variant sandbox generation for the training.
6. Assign the 30-sandbox pool to the training instance.

The supplied platform documentation describes APG as using `variables.yml`
to generate per-sandbox values and the training level's "Correct Answer -
Variable Name" to reference those variables.

## Notes

The original SEED Lab source files and license/copyright notices supplied
by the user are retained inside
`provisioning/roles/server/files/Labsetup`. The scenario text itself is
rewritten rather than copying the PDF verbatim.

The exercise is intentionally isolated and should only be run inside the
CyberRange sandbox.
