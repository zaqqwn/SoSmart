# SoSmart usability test pack

For the developer running the test (the facilitator), and as an appendix for the report.
Method: task-based usability testing with think-aloud, followed by the System Usability
Scale (SUS). Five participants are enough to find most usability problems.

## 1. Before the day

- **Participants:** 5 UiTM Jasin students who did not help build SoSmart. Mix buyers and
  people who have sold something before.
- **Devices:** the participant's own phone (Chrome), plus your laptop or a second phone
  already logged in as the seller account (saves them logging out and in mid-test).
- **Link:** start Laragon, `php artisan serve --host=127.0.0.1 --port=8000` and
  `ngrok http 8000`; give the participant the ngrok HTTPS link.
- **Accounts** (seeded, password `password`):
  - Buyer: `arif@student.uitm.edu.my`
  - Seller: `aina@student.uitm.edu.my`
- **Data:** the tasks create real orders and requests in the development database. Note
  each participant's order and request numbers so you can tell their results apart. Only
  reset with `php artisan migrate:fresh --seed` if you accept losing every record.
- **Print:** one results sheet (section 4) and one SUS form (section 5) per participant.

## 2. What to say at the start

> "This is a student marketplace for UiTM. I'm testing the system, not you, so there are
> no wrong answers. Please say out loud what you're thinking as you go. I can't help
> during the tasks, but I'll answer questions at the end. It takes about 20 minutes, and
> your name won't appear in my report. Is that okay?"

Then log them in as **Arif** on their phone.

## 3. Tasks

Read each task aloud exactly as written. Do not point at the screen or name a button.
Start timing when you finish reading; stop when they finish or give up.

| # | Task (read aloud) | Done when | Use cases |
|---|---|---|---|
| 1 | "You want Aina's Nasi Lemak Run delivered tomorrow. Order 2 of them, and tell her 'no sambal'." | Order page shows "Waiting for Aina" | UC05, UC06 |
| 2 | "You ordered printing from Danish earlier. Find out what you need to do next, and go to where you would upload your payment receipt. Stop there." | Pay page is open | UC07, UC09 |
| 3 | "You urgently need someone to buy you lunch from the cafeteria. Ask nearby sellers for help, and offer RM5." | Active request page with the countdown | UC12, UC13 |
| 4 | *(Hand over the seller device, logged in as Aina.)* "You are now Aina. Someone just asked for urgent food help. Take the job." Must be done **within 5 minutes of task 3**. | "Request accepted" message on the new order | UC19, UC20 |
| 5 | "Still as Aina: another order is waiting for you. Accept it." | Order page shows "Waiting for payment" | UC15, UC16 |
| 6 | *(Back to their phone as Arif.)* "Go back to your lunch request and find out who is helping you." | Order page opened from the request | UC13 |

**Watch for, and note:**

- where they hesitate (more than about 5 seconds without acting);
- where they tap something that is not a button;
- anything they say out loud ("where is…", "oh, I thought…");
- whether they notice the amber "Your move" lines and the pink-red Urgent request button.

## 4. Results sheet (one per participant)

Participant code: P__  Date: ______  Buyer before? Y / N  Sold before? Y / N

| Task | Result: ✓ alone / ~ with a hint / ✗ gave up | Time (mm:ss) | Wrong taps | Notes (hesitations, quotes) |
|---|---|---|---|---|
| 1 | | | | |
| 2 | | | | |
| 3 | | | | |
| 4 | | | | |
| 5 | | | | |
| 6 | | | | |

After the tasks, ask:

1. "What was the easiest part?"
2. "What was the most confusing part?"
3. "Was there anything you expected to see but didn't?"

## 5. SUS questionnaire (one per participant)

Circle one number for each statement: **1 = strongly disagree, 5 = strongly agree.**

| # | Statement | 1 | 2 | 3 | 4 | 5 |
|---|---|---|---|---|---|---|
| 1 | I think that I would like to use this system frequently. | | | | | |
| 2 | I found the system unnecessarily complex. | | | | | |
| 3 | I thought the system was easy to use. | | | | | |
| 4 | I think that I would need the support of a technical person to be able to use this system. | | | | | |
| 5 | I found the various functions in this system were well integrated. | | | | | |
| 6 | I thought there was too much inconsistency in this system. | | | | | |
| 7 | I would imagine that most people would learn to use this system very quickly. | | | | | |
| 8 | I found the system very cumbersome to use. | | | | | |
| 9 | I felt very confident using the system. | | | | | |
| 10 | I needed to learn a lot of things before I could get going with this system. | | | | | |

The statements are Brooke's standard SUS (1996). Keep the wording unchanged so your score can
be compared with published averages; cite Brooke, J. (1996) "SUS: a quick and dirty usability
scale" in the report.

### Scoring

For each participant:

1. Odd items (1, 3, 5, 7, 9): score − 1.
2. Even items (2, 4, 6, 8, 10): 5 − score.
3. Add the ten results and multiply by **2.5**, giving 0–100.

Then average the five participants.

| SUS score | What it means |
|---|---|
| above 80.3 | Excellent (top 10% of systems) |
| 68 | Average |
| below 51 | Poor; serious problems |

Example: answers 4, 2, 5, 1, 4, 2, 5, 1, 4, 2 give (3+3+4+4+3+3+4+4+3+3) × 2.5 = **85**.

## 6. After all five sessions

1. Put every participant's task results in one table: completion rate per task, average time.
2. List every problem seen by **two or more** participants, with the screen and a quote.
3. Fix those problems, then (if time allows) test the fixed screens with 2–3 new students.
4. In the report: method, participants (no names), the task table, SUS average with the
   scale above, the problem list, and what you changed because of it.
