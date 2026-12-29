# Sources: Telegram bot notifications and the Waterfall model

Checked 23 December 2026. Confidence labels:

- **Opened**: the source itself was read (the relevant sections, not always every page).
- **Abstract only**: only the publisher's abstract or metadata was seen.

For web pages that change, the APA references carry a retrieval date. Change it if you open the page again.

---

# Part A. Telegram bot notifications

## A1. What a bot and the Bot API are

- Telegram describes bots as small applications that run inside the Telegram app. A developer's server talks to Telegram's intermediary server over HTTPS, using a simplified interface called the Bot API. That server handles the encryption and the communication with Telegram itself.
- The Bot API reference calls it an HTTP-based interface for building bots.
- `sendMessage` sends a text message to the chat named by `chat_id`. The text can be 1 to 4,096 characters, and a successful call returns the sent message.
- The reference now lists `chat_id` as "Optional" because of one special case (an ephemeral reply to a callback query). For an ordinary alert it is required.

Sources: https://core.telegram.org/bots and https://core.telegram.org/bots/api#sendmessage

> Telegram. (n.d.-a). *Bots: An introduction for developers*. Retrieved December 23, 2026, from https://core.telegram.org/bots

> Telegram. (n.d.-b). *Telegram Bot API*. Retrieved December 23, 2026, from https://core.telegram.org/bots/api

**Confidence:** Opened. The API page was at version 10.5 (22 November 2026).

## A2. The user must start the conversation; deep linking

- Bots cannot start conversations with users. The user must message the bot first or add it to a group. This is why the system needs a linking step before it can send alerts.
- A link of the form `https://t.me/<bot>?start=<parameter>` opens the chat. The bot then receives `/start <parameter>`, so the system can match the chat to an account.
- The parameter may be up to 64 characters: letters, digits, `_` and `-`.
- Users see a Start button the first time they open the bot.

Sources: https://core.telegram.org/bots (cannot start conversations) and https://core.telegram.org/bots/features#deep-linking

> Telegram. (n.d.-c). *Telegram bot features*. Retrieved December 23, 2026, from https://core.telegram.org/bots/features

**Confidence:** Opened.

## A3. getUpdates versus webhooks

- There are two mutually exclusive ways to receive incoming messages. With `getUpdates` the server asks Telegram for updates (long polling). With a webhook, Telegram sends them to a URL.
- `getUpdates` does not work while a webhook is set. Undelivered updates are kept for no more than 24 hours.
- A webhook needs a valid SSL certificate and port 443, 80, 88 or 8443.
- *Inference, not stated by Telegram:* polling suits a system on a local machine with no public HTTPS address. Sending an alert needs neither method; they are only for incoming messages such as `/start`.

Sources: https://core.telegram.org/bots/api#getting-updates and https://core.telegram.org/bots/faq

> Telegram. (n.d.-d). *Bots FAQ*. Retrieved December 23, 2026, from https://core.telegram.org/bots/faq

**Confidence:** Opened.

## A4. Cost and rate limits

- Telegram says the bot platform is free for users and developers (n.d.-a).
- Limits in the FAQ (n.d.-d):
  - One chat: avoid more than one message per second. Short bursts may pass, then error 429 follows.
  - One group: no more than 20 messages per minute.
  - Bulk sending: about 30 messages per second.
- An optional paid broadcast feature raises the bulk limit to 1,000 per second, at 0.1 Stars for each message above the free 30 per second. So write "free for ordinary use", not "always free".
- When a limit is exceeded, the API response can include `retry_after`, the number of seconds to wait (n.d.-b, `ResponseParameters`).

**Confidence:** Opened.

## A5. When a user blocks the bot

What Telegram documents:

- **Bot API:** in private chats, a `my_chat_member` update is sent only when the user blocks or unblocks the bot (n.d.-b).
- **Core Telegram API error list:** `403 USER_IS_BLOCKED`, described as "You were blocked by this user", is listed for `messages.sendMessage`. The same error name is also listed there under code 400.
- **Core API error page:** describes 403 as a privacy violation and gives writing to someone who has blacklisted the sender as its example.

What it does not document: the exact Bot API message developers see, "Forbidden: bot was blocked by the user". A search of the Bot API page for "Forbidden" and "403" found no description of it, and the Bots FAQ does not mention it.

**Safe wording for the report:** "If a student blocks the bot, the message cannot be delivered and Telegram returns an error (Telegram, n.d.-e)." Present the exact Bot API text as behaviour seen in your own testing, if you have tested it.

Sources: https://core.telegram.org/api/errors and the list linked from it, https://core.telegram.org/api/errors.json

> Telegram. (n.d.-e). *Error handling*. Retrieved December 23, 2026, from https://core.telegram.org/api/errors

**Confidence:** Opened (page and JSON file).

## A6. Privacy limitation: bot chats are not end-to-end encrypted

- Private and group chats are cloud chats, protected by server-client encryption and stored on Telegram's servers. Only Secret Chats add end-to-end encryption (Telegram FAQ; Privacy Policy 3.3.1 and 3.3.2).
- A bot developer can receive the user's screen name, username, profile picture and any message sent to the bot (Privacy Policy 6.3).
- Telegram's error/method list marks the call that requests an encrypted chat (`messages.requestEncryption`) as user-only, so a bot cannot open a Secret Chat.
- *Inference from these statements:* a bot chat is a cloud chat without end-to-end encryption. No official page read here says this in one sentence.
- Design consequence: keep alerts short, leave out sensitive data, and let the user open the website for details.

Sources: https://telegram.org/faq and https://telegram.org/privacy

> Telegram. (n.d.-f). *Telegram FAQ*. Retrieved December 23, 2026, from https://telegram.org/faq

> Telegram. (n.d.-g). *Telegram privacy policy*. Retrieved December 23, 2026, from https://telegram.org/privacy

**Confidence:** Opened. The conclusion about bots is an inference, as marked.

## A7. Published papers on Telegram bot notifications

### Waliyansyah and Novita (2021): closest match

- A web-based waste bank information system built with **Laravel, PHP and MySQL**, using the **Waterfall** method, UML and **Telegram bot notifications** to customers about balances, savings and withdrawals.
- Reports 100% on black-box and white-box tests and 98% on user acceptance testing.
- Limits: a short paper in a small journal, one site, and it does not measure notification delivery or speed.

> Waliyansyah, R. R., & Novita, M. (2021). Waste bank data management information system with web-based Telegram bot notification feature at Mawar Garbage Bank. *Journal of Intelligent Computing and Health Informatics*, *2*(1), 23–28. https://doi.org/10.26714/jichi.v2i1.7930

**Confidence:** Opened (full PDF).

### Osman et al. (2022): UiTM, with measured response time

- A home security system from UiTM Perlis that sends alerts through a Telegram bot, also developed with the **Waterfall** model (analysis, design, implementation, testing, maintenance).
- Notifications took 1.10 to 5.50 seconds, which the authors judged reasonable. They note that the result depends on internet speed. Thirty respondents took part in the acceptance test.
- Limits: an IoT system, not a marketplace, with a small sample.

> Osman, M. N., Ismail, M. H. F., Sedek, K. A., Othman, N. A., & Maghribi, M. (2022). A low-cost home security notification system using IoT and Telegram bot: A design and implementation. *Journal of Computing Research and Innovation*, *7*(2), 327–337. https://doi.org/10.24191/jcrinn.v7i2.325

**Confidence:** Opened (full PDF).

### Prakosa et al. (2023): purchase notifications

- A real-time Telegram bot notification system for buying and monitoring Wi-Fi vouchers. The authors argue that SMS adds cost and email can land in spam, which supports choosing Telegram.
- Limits: the abstract claims fast and effective delivery, but no response-time figure was found in the text.

> Prakosa, B. A., Hendrawan, A. H., Setiadi, I. H., Ritzkal, Riawan, I., & Riana, F. (2023). Implementation of a real-time Wi-Fi voucher notification system utilizing Telegram API bot. *Ingénierie des Systèmes d'Information*, *28*(6), 1587–1596. https://doi.org/10.18280/isi.280615

**Confidence:** Opened (parts of the PDF). "Ritzkal" appears as a single name in the paper.

### Petrosyan et al. (2023): university setting, optional

- A Telegram bot that automatically tells students about academic debts (failed or outstanding assessments) and when they can clear them.

> Petrosyan, A. S., Surmachevskaya, A. A., Novichkov, A. A., Lukin, D. G., & Gareeva, G. A. (2023). Automatic notification of academic debts based on Telegram. *International Journal of Advanced Studies*, *13*(3), 163–179. https://doi.org/10.12731/2227-930x-2023-13-3-163-179

**Confidence:** Abstract only. Read the paper before citing it.

## A8. Telegram use in Malaysia

- MCMC's Internet Users Survey 2022 reports that Telegram use among internet users rose from **40.0% in 2020 to 56.4% in 2022**. WhatsApp was at 97.7% in 2022.
- Sample: 2,401 internet users, by telephone, from 31 December 2021 to 13 May 2022.
- The figures cover internet users in general, not students. WhatsApp is far more common, so do not claim that Telegram is the most used app.
- The appendix table labels this "account ownership", while the main text speaks of users.

> Malaysian Communications and Multimedia Commission. (2022). *Internet users survey 2022*. https://www.mcmc.gov.my/skmmgovmy/media/General/IUS-2022.pdf

**Confidence:** Opened, through the Internet Archive copy of the official PDF (https://web.archive.org/web/20240331170848/https://www.mcmc.gov.my/skmmgovmy/media/General/IUS-2022.pdf). MCMC's own site refused automated access, so check that the link opens. Telegram figure: p. 39; table: p. 98. The copyright notice says 2022, although the text mentions Twitter's later rename to X, so actual release may have been later.

---

# Part B. Waterfall model

## B1. Definition and phases

- **Current definition:** a sequential process in which a phase starts only when the one before it has finished. Saravanos and Curinga (2023) use five phases: analysis, design, implementation, testing and maintenance.
- **Royce (1970), what it really says:**
  - His Figure 2 shows the sequence for a large program delivered to a customer.
  - He expects iteration between neighbouring steps, and warns that in practice it is not confined to them, because testing comes late and can force a major redesign.
  - Of the plain sequence he wrote: "I believe in this concept, but the implementation described above is risky" (12 words).
  - He then adds five improvements: program design first, document the design, do it twice, plan and monitor testing, and involve the customer.
  - He also says a very simple analysis-and-coding approach is enough when the effort is small and the builders will operate the product. That refers to his Figure 1, **not** to the full Waterfall sequence.
- Cite Royce for the origin of the sequence. Do not cite him as recommending a strict one-way Waterfall.

> Royce, W. W. (1970). Managing the development of large software systems. *Proceedings of IEEE WESCON*, *26*, 1–9.

**Confidence:** Opened (scanned reprint: https://web.archive.org/web/2016/http://www-scf.usc.edu/~csci201/lectures/Lecture11/royce1970.pdf; the page numbers printed on it are those of a later reprint). The 1970 volume and page numbers come from a secondary listing, not from the original proceedings. No DOI was confirmed.

## B2. When Waterfall suits a project

| Condition | Support |
|---|---|
| Requirements understood early and unlikely to change | Saravanos and Curinga (2023); Mishra and Alzoubi (2023) |
| Simple, well-defined project | Mishra and Alzoubi (2023) |
| Documentation needed at each stage | Mishra and Alzoubi (2023) |
| Fixed schedule or limited budget | Mishra and Alzoubi (2023) |
| Student project, fixed requirements, inexperienced team | Madiah et al. (2024) |

### Madiah et al. (2024): best support for a student project

- A Multimedia University (Melaka) case study of a student group that built a website using Waterfall in about 14 weeks.
- Waterfall was chosen because the requirements were known, documentation was needed, time was limited and the team lacked experience.
- Limits, stated by the authors: one group was studied, so the paper **cannot show that Waterfall is better** than RAD, Agile or iterative models. It was a group using Wix, not a single developer writing Laravel code. The point about inexperienced teams rests on a vendor blog.

> Madiah, M., Ng, K. X., Tan, Y. W., Tan, Z. H., Chong, Z. T., & Chan, J. X. (2024). Wix for web development and the application of the Waterfall model and project based learning for project completion: A case study. *Journal of Informatics and Web Engineering*, *3*(2), 212–228. https://doi.org/10.33093/jiwe.2024.3.2.16

**Confidence:** Opened (full PDF).

**Single developer:** no source from 2020 or later was found that says Waterfall suits a one-person project. Argue this from your own circumstances, not with a citation.

## B3. Limitations

- **Inflexible:** completed phases are frozen, so change is hard (Saravanos & Curinga, 2023; Mishra & Alzoubi, 2023).
- **Late testing and little customer review:** problems may appear only near the end (Mishra & Alzoubi, 2023; Royce, 1970).
- **Lower measured success:** in a South African survey covering 617 software projects, Waterfall projects averaged 47% success and Agile projects 88.2%. These are survey assessments from organisations, not student projects.

> Khoza, L., & Marnewick, C. (2020). Waterfall and Agile information system project success rates: A South African perspective. *South African Computer Journal*, *32*(1), 43–73. https://doi.org/10.18489/sacj.v32i1.683

**Confidence:** Opened (relevant sections of the PDF).

## B4. A Waterfall figure you can use

**Option 1, simplest: Wikimedia Commons.** Five phases: requirements, design, implementation, verification, maintenance.

- Authors: Peter Kemp and Paul Smith. Licence: **CC BY 3.0** (reuse and adaptation allowed with credit and a link to the licence).
- Page: https://commons.wikimedia.org/wiki/File:Waterfall_model.svg

> Kemp, P., & Smith, P. (2010). *Waterfall model* [Diagram]. Wikimedia Commons. https://commons.wikimedia.org/wiki/File:Waterfall_model.svg

Caption note: *From* Waterfall model*, by P. Kemp and P. Smith, 2010, Wikimedia Commons (https://commons.wikimedia.org/wiki/File:Waterfall_model.svg). CC BY 3.0.*

**Option 2, stronger academically: Figure 1 of Saravanos and Curinga (2023)**, which the authors adapted from Bassil and Sommerville. Phases: analysis, design, implementation, testing, maintenance. The article is **CC BY 4.0**.

**Recommendation:** draw your own version of Option 2 with your project's phases, captioned "Adapted from Saravanos and Curinga (2023), CC BY 4.0".

**Confidence:** Opened (Commons page, the SVG's labels, and the article's figure caption and licence).

## B5. Do the two papers already cited support pure Waterfall?

### Saravanos and Curinga (2023): yes, for definition and suitability

**For**
- Says neither Agile nor Waterfall is superior; each fits particular situations.
- Says Waterfall appears best suited to requirements that are well understood at the start and unlikely to change much.
- Notes that Waterfall is still widely used.

**Against, or limits**
- Repeats the criticism that it is extremely inflexible, and quotes Royce's warning.
- Its suitability example is complex, reliable, safety- or security-critical systems, **not small projects**.
- The study is a simulation of 100 projects in a software house, about staffing and completion times. It does not compare Waterfall with Agile or test whether Waterfall is a good choice. Its suitability statement is background, cited to Sommerville.

> Saravanos, A., & Curinga, M. X. (2023). Simulating the software development lifecycle: The Waterfall model. *Applied System Innovation*, *6*(6), Article 108. https://doi.org/10.3390/asi6060108

**Confidence:** Opened (article page and the arXiv version, 2308.03940).

### Mishra and Alzoubi (2023): only partly; its conclusion favours hybrid

**For**
- Its decision tree section says Waterfall generally works well for **simple** projects and for well-defined tasks.
- It suits requirements known from the start, set timelines and limited budgets.
- Documentation is a key part of every stage.
- Small Waterfall projects succeed more often than large ones (reported from an industry blog).

**Against**
- Reports that about 15% of Waterfall projects succeeded and 30% failed, against 40% and 10% for Agile (Standish Group figures, second-hand).
- Calls it rigid, with testing at the end and little customer involvement. Its comparison table says developers should be highly skilled, which works against a student project.
- **Concludes that no single method fits every project and that firms may need a hybrid** of Agile and Waterfall.
- The decision tree draws largely on professional websites and blogs, so its evidence is weak.

Cite it for the selection criteria, and say openly that it also recommends hybrids. Do not write that it recommends pure Waterfall.

> Mishra, A., & Alzoubi, Y. I. (2023). Structured software development versus agile software development: A comparative analysis. *International Journal of System Assurance Engineering and Management*, *14*(4), 1504–1522. https://doi.org/10.1007/s13198-023-01958-5

**Confidence:** Opened (open-access full text, CC BY 4.0).

### Suggested argument (paraphrase it)

> Waterfall was chosen because the main requirements were agreed at the start, the scope was limited, and each stage had to produce a document for assessment. These conditions match those described by Saravanos and Curinga (2023) and Mishra and Alzoubi (2023), and a comparable student project was completed this way (Madiah et al., 2024). Its main weakness is that late changes are difficult to accommodate.

Use this only if it is true of the project. If requirements changed after supervisor reviews, say so and explain how the changes were handled; a reader may otherwise question the claim of stable requirements.

---

# Not confirmed

1. **"Forbidden: bot was blocked by the user"**: this exact Bot API text was not found in the official pages searched. Only the related `USER_IS_BLOCKED` error and the `my_chat_member` update are documented.
2. **One official sentence saying that bot chats are not end-to-end encrypted**: not found. It is inferred from the FAQ, the Privacy Policy and the method list.
3. **Newer MCMC Telegram figures**: a 2024 survey was announced, but no results were found. The 2022 figures are the latest confirmed here.
4. **MCMC's live PDF link**: not opened directly, only the archived copy.
5. **Department of Statistics figure of 3.7% for Telegram** (New Straits Times, 2023): the meaning was unclear and the original was not checked. Do not use it.
6. **Petrosyan et al. (2023)**: abstract only.
7. **Royce (1970)**: original proceedings volume and pages not checked against the 1970 publication; no DOI confirmed.
8. **Waterfall for a single developer**: no source from 2020 or later found.
9. **Peer review**: assumed from journal publication. Each journal's review policy and indexing were not checked.

---

# Part C. Model figures in Section 2.9 (checked 25 December 2026)

All three figures were redrawn, not copied, so each is captioned "Adapted from".

| Report figure | Source figure | Licence | What was changed |
|---|---|---|---|
| 2.7 Waterfall | Figure 1, Saravanos and Curinga (2023) | CC BY 4.0 | "Analysis" written as "Requirement Analysis" |
| 2.8 Modified Waterfall | Figure 2 (p. 360), Hamid et al. (2022) | CC BY-SA 4.0 | Return arrows dashed |
| 2.9 Agile | Figure 1 (p. 100), Diansyah et al. (2023) | CC BY-SA | Arrows follow the order in the paper's text (requirements, design, coding); the arrow in the paper's own figure points from design to requirements. "Elication" corrected to "Elicitation" |

> Hamid, J. N., Adnan, A., & Mohd Ekhsan, H. (2022). e-Runner: A mobile application for campus food delivery service. *Journal of Computing Research and Innovation*, *7*(2), 357–365. https://doi.org/10.24191/jcrinn.v7i2.331

> Diansyah, A. F., Rahman, M. R., Handayani, R., Nur Cahyo, D. D., & Utami, E. (2023). Comparative analysis of software development lifecycle methods in software development: A systematic literature review. *International Journal of Advances in Data and Information Systems*, *4*(2), 97–106. https://doi.org/10.25008/ijadis.v4i2.1295

**Confidence:** Opened (both PDFs, the figure and the text around it).

**Citation changed (25 Dec 2026):** Section 2.9.2 now cites Hamid et al. (2022, p. 360) for returning to a previous phase. It cited Leong et al. (2023) before, but no such statement was found in the part of that article that was read. Leong et al. was cited nowhere else, so its entry was removed from References.
