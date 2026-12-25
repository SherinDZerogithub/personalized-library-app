# Prompts for building the Leaf mobile app

Finish prompts 1, 2 and 3 in Leaf-Build-Prompts.md (the website) first. Then paste one prompt at a time into Claude in VS Code, in this order. Try each screen on a real phone and make a git commit before the next one. The design is in Leaf-Mobile-App-Plan.docx and the pictures are in the mobile-mockups folder.

"Web prompt" always means a prompt in Leaf-Build-Prompts.md.

## Set up

### 1. Rules for the mobile app

Needs web prompts 1 to 3 finished first.

```text
We are adding a mobile app for Leaf, for Android and iPhone. Do not build any screens yet.

Read CLAUDE.md, docs/Leaf-Mobile-App-Plan.docx if you can open it, and every picture in docs/mobile-mockups. Look at the current Laravel routes, models and services too.

Create mobile/CLAUDE.md with these rules:
- The app is React Native with Expo and TypeScript, in the mobile folder of this project. Use the latest stable Expo SDK and Expo Router. Install packages with "npx expo install" so the versions match.
- Read the current Expo documentation before using a package. Do not rely on memory, because it changes often.
- Laravel stays the only backend. The app talks to it through /api/v1. Rules, statistics and permissions stay in Laravel, so the website and the app always agree.
- Use the colours, fonts and wording rules from the main CLAUDE.md. Lantern yellow is only for buttons and achievements.
- Buttons are at least 48 points tall. Main buttons sit in the lower half of the screen. Everything works with large text, TalkBack and VoiceOver.
- Animations stop when Reduce Motion is on. Every shake, tilt or swipe also has a button that does the same thing.
- Never put keys, passwords or login tokens in the code or in git.
- The computer is Windows. Test with a real Android phone or the Android emulator, and with Expo Go when it supports the feature.

Then check that Node, Git and PHP are installed, and tell me anything I still need to install, step by step.
```

### 2. Build the API

Laravel work. The app can't talk to the site without it.

```text
The Laravel app has only web pages, so build an API for the mobile app.

1. Run "php artisan install:api" to add Laravel Sanctum and routes/api.php. Add HasApiTokens to the User model. Put everything under /api/v1.
2. Add endpoints to register, log in, log out and get the current reader. Logging in returns a token named after the device. Limit login attempts. Use the same sign-up rules as the website, including the age rule if it exists.
3. Add endpoints for: my books with filters and pages, one book, add, update, rate, remove, search, look up by ISBN, trending, recommendations and genres.
4. Move the logic now inside LibraryController into small action classes that both the website and the API use. Do not copy it. The website must work exactly as before.
5. Return data through API Resource classes. Never return email addresses or notes of other readers.
6. BookMetadataService::findByIsbn does not return the page count, although searchBooks and findByGoogleId do. Add page_count from pageCount there, and make sure it is saved. Add a command I can run to fill it in for existing books that have none. The seed spiral and forecasts need it.
7. Use the same error format everywhere, with a short message a reader can understand.

Write feature tests for every endpoint, including: no token, another reader's book, a wrong ISBN, and Google Books not answering. Run all the old tests too.
```

### 3. Sync that survives bad signal

Laravel work.

```text
Readers will save pages on buses and planes, so the API must accept late and repeated updates.

1. Add POST /api/v1/sync/reading-sessions. It takes a list of up to 100 sessions, each with a UUID made on the phone, book_id, start_page, end_page, minutes, mood_word and read_at.
2. Add a unique client_uuid column to reading_sessions. Sending the same session twice must not save it twice or give acorns twice.
3. The reader's current page comes from the session with the latest read_at, not from whichever arrives last.
4. Refuse dates in the future, but allow 5 minutes of clock difference. Accept sessions up to 30 days old.
5. Handle each session separately, and return for each one: saved, already saved, or refused with a reason.
6. Work out streaks and statistics again after old sessions arrive.

Test: the same list sent twice, sessions arriving in the wrong order, one bad session in a good list, a book the reader does not have, and two phones used by one reader.
```

### 4. Start the app and its look

```text
Create the Expo app in the mobile folder and build the shared look. Use docs/mobile-mockups/home.jpg and shelf.jpg.

1. Create it with TypeScript and Expo Router. Add ESLint and a test setup.
2. Add five tabs: Home, Shelf, Read, Explore and Me. Match the tab bar in the mockups, with safe space for the notch and the bottom bar.
3. Put colours, spacing and text styles in one theme file. Load Fraunces, Karla and Shantell Sans.
4. Make shared parts: button, card, bottom sheet, progress bar, mood chips, empty state and error message.
5. Turn the drawings in docs/mobile-mockups/source/lib.js and screens.js into react-native-svg components: hills, stars, mushroom, lantern, sprout, flame and leaf.
6. Make the sky follow the phone's time: dawn, day, dusk and night.
7. Add a hidden "Drawings" page, only in development, that shows every part on one screen.

Tell me exactly how to open it on my phone from Windows, including what to do if the phone cannot reach the computer.
```

### 5. Sign in and connect

```text
Connect the app to the API.

1. Build the Sign in and Create account screens: a round door in a tree trunk, with the form below it. The keyboard must never cover the button.
2. Keep the login token in expo-secure-store only. Never in AsyncStorage or logs.
3. Put the API address in an environment setting. "localhost" on a phone means the phone itself, so explain how to use my computer's network address, and how to start Laravel with --host=0.0.0.0. For the Android emulator, use 10.0.2.2.
4. Use TanStack Query for loading data. Show clear messages for no internet, server down, and signed out.
5. If the token stops working, sign out, but keep unsent reading sessions safe for that same reader.
6. Add Sign out on the Me tab.

Use only https addresses in release builds. Test signing in, a wrong password, no internet, and an expired token.
```

### 6. Reading diary that works offline

```text
Make saving a page work with no internet.

1. Save every reading session on the phone first, using expo-sqlite, with a UUID. Then send it to /api/v1/sync/reading-sessions.
2. The page number on screen must change straight away, before the server answers.
3. Send waiting sessions when the app opens, when the internet returns, and after each save. If sending fails, try again with longer waits.
4. Show a small "Saved on this phone" note while something is waiting. Remove it when it is sent. Never show an error only because the internet is off.
5. Keep the shelf and open books on the phone, so they can be read offline.
6. If two readers use the same phone, never mix their data.

Test in flight mode: save three times, close the app fully, open it, turn the internet on, and check that each session arrives once.
```

## The main screens

### 7. Home with the living tree

Needs web prompt 5.

```text
Build the Home tab to match docs/mobile-mockups/home.jpg.

1. Draw the tree from the reader's real books: gold leaf for finished, lantern for reading, cocoon for paused, pink bud for want to read, fallen leaf for did not finish. Use the user id as the random seed, so it is the same tree every time. The number of branch levels is log2(finished books + 1), rounded down, from 2 up to 6. Tell the reader how many books until the next level.
2. Tapping an item shows a small card with the title and an "Open book" button. The touch area must be at least 44 points, even when the drawing is smaller. Also add a plain list for screen readers.
3. Tilting the phone moves the hills and stars a little, for depth. Turn this off with Reduce Motion.
4. The card at the bottom shows the last book read, its progress and a "Read" button that opens the campfire with that book. With no book in progress, offer "Choose a book".
5. Below the first screen: today's quest, trending books and similar readers.
6. Pull down to refresh, with a leaf that sways while loading.
7. New readers see a seedling and a "Scan your first book" button.

It must scroll smoothly on a cheap Android phone. Draw the tree once and keep it. Test with 0, 11 and 200 books.
```

### 8. Shelf

Needs web prompt 6.

```text
Build the Shelf tab to match docs/mobile-mockups/shelf.jpg.

1. Wooden shelves scroll up and down, one group for each status, including Paused and Did not finish. A long group scrolls sideways.
2. Spine width comes from the page count, but never less than 44 points. Titles shrink, then end with "...", and never run off the spine.
3. Tap a spine: it tips forward and opens a sheet with cover, author, progress and "Open book".
4. Press and hold for quick choices: change status, rate, remove. Ask before removing.
5. Add filters by status, genre and mood, and a Covers view. Remember the choice.
6. Keep the "Scan a book" button in the bottom right corner, but never on top of a book that can't be scrolled clear of it.
7. Use the same saved order as the website.

Use a fast list so 500 books scroll smoothly. Make it work offline with saved data.
```

### 9. Book page and the page saver

Needs web prompt 7. Uses two mockups.

```text
Build the book page to match docs/mobile-mockups/book.jpg and the sheet in save.jpg.

1. Draw the seed spiral with React Native Skia: angle = n x 137.508 degrees, distance = c x sqrt(n). It must stay smooth with 1,500 pages.
2. "Save page" opens a sheet. It starts on the current page, with plus and minus buttons, holding them to go faster, and tapping the number to type it.
3. Offer five mood words. They are optional.
4. After saving, close the sheet and light up the new seeds one by one in under 1.5 seconds, with a light tap you can feel (expo-haptics).
5. If the reader lowers the page number, ask "Fix the page number?" and do not count it as reading.
6. Reaching the last page is the big moment: a gold leaf falls, with a stronger vibration. Then ask for a star rating.
7. Show the likely finish range only when there are at least 7 reading days.
8. If the page count is missing, ask for it before showing the spiral.

Saving must take no more than three taps from opening the app. Check that and tell me the taps.
```

### 10. Scan a barcode

```text
Build "Scan a book" to match docs/mobile-mockups/scan.jpg.

1. Use expo-camera to read EAN-13 barcodes. Ask for the camera only when the reader opens this screen, and explain why first. If they say no, let them type the ISBN.
2. Accept only numbers starting with 978 or 979, and check the last digit: multiply the digits by 1, 3, 1, 3 and so on, and the total must divide by 10. Ignore anything else quietly.
3. Look up the ISBN through our API. Show cover, title, author and pages, with "Add to shelf" and "Scan again".
4. If the reader already has it, say so and offer "Open book".
5. If the book is not found, open a short form with the ISBN filled in.
6. Add "Scan many": keep scanning, collect a list, then add them all at once. Do not add the same book twice.
7. Add a torch button for dark rooms.
8. After a scan, tapping the barcode number shows the check digit sum for that book, step by step.

Test the check digit with 9781234567897, which is valid, and 9781234567890, which is not. Do not save any camera pictures.
```

### 11. Search, profile and settings

Needs web prompts 8 and 21.

```text
Build the remaining main pages in the same style.

1. Search from the Shelf tab: results as you type, with a short wait between requests, recent searches, and one-tap "Add to shelf".
2. My profile on the Me tab: tree, bio, followers, and links to Journal, Observatory, Garden and Settings.
3. Other readers' profiles, with follow requests. Follow the privacy and blocking rules on the server. If they are not built yet, stop and tell me.
4. Report and Block on every profile and on anything another reader wrote.
5. Settings: name, bio, yearly goal, profile visibility, reminders, sounds and vibration.
6. "Delete my account" inside the app. Explain what will be removed, ask for the password, then delete the account and its data on the server. Also make a page on the website where someone can ask for this without the app, because the app stores ask for both.
7. "Download my data" as a file.

Test that a deleted reader's token no longer works, and that blocked readers cannot see each other.
```

## Reading time

### 12. The face-down campfire

Needs the first half of web prompt 22.

```text
Build the Read tab to match docs/mobile-mockups/hearth.jpg. The idea: put the phone face down and read a real book.

1. Choose a book and 10, 25 or 45 minutes. The fire gets smaller as time passes.
2. Use expo-sensors to notice when the phone is face down. After 3 seconds face down, dim the screen and give one soft vibration. Picking it up pauses nothing, and never scolds. Show a calm "Welcome back" with the time left.
3. Save the start time and work out the time left from the clock. The timer must stay correct if the screen locks, the app is closed, or the phone restarts.
4. Plan a phone notification for the end when the session starts. Cancel it if the reader ends early.
5. Keep the screen awake only while the campfire is open, and only if the reader allows it in settings.
6. Sounds with volume sliders: fire, rain and owls. They keep playing with the screen locked, and stop for phone calls. Use the same sound files as the website if they exist, and record where they came from.
7. At the end open the page saver with the minutes filled in.
8. Show face-down minutes as a bonus fact. Reading without it counts the same.

Test on a real phone: locked screen, a phone call, silent mode, and force-closing the app.
```

### 13. Kind reminders

```text
Add reminders that help and never nag. Use notifications planned on the phone itself, so no push server is needed.

1. Do not ask for permission when the app first opens. Ask after the reader's third saved page, and explain what they will get.
2. Suggest a time from their own reading. Times go round a clock, so turn each hour into an angle, average the sines and cosines, and turn it back. 22:00, 23:00, 23:30, 00:30 and 01:00 must give about 23:36, not 14:00.
3. At most one reminder a day, none from 23:00 to 07:00 unless the reader picks a time there, and none if they have already read today.
4. Say something useful, for example "18 pages takes you to page 218. About 24 minutes." Use only real numbers from their reading.
5. When the embers are low, say "Your embers are still glowing". Never use guilt, fear or sad creatures.
6. If three reminders in a row are ignored, send fewer and then stop. Offer to start again in the app.
7. Tapping a reminder opens the campfire with that book.
8. Reminders can be turned off in one tap. Hide book titles on the lock screen if the reader chooses that.

Write tests for the clock average and for the rules in 3 and 6.
```

### 14. Home screen widgets

Needs a development build, not Expo Go.

```text
Add home screen widgets using expo-widgets. Read its current documentation first and check what it supports on Android and on iPhone in our Expo version. If something is not supported, tell me before you try another way.

1. A small widget: current book, page and progress, like the one in docs/mobile-mockups/lock.jpg. Tapping it opens the page saver.
2. A small widget: today's quest.
3. A medium widget: the campfire embers and the last book, with a "Read" link.
4. Update them after each saved page and once a day. They must also look right when the phone is offline, signed out, or has no books.
5. A setting hides book titles on widgets.

Make a development build with EAS and explain each step for Windows. Tell me clearly which steps need a paid Apple account, and finish the Android part first.
```

## Explore and the maths

### 15. Observatory on the phone

Needs web prompt 9.

```text
Build the Observatory, opened from the Me tab, to match docs/mobile-mockups/observatory.jpg.

1. Get all numbers from ReadingStatsService through the API. Do not work them out again in the app.
2. Show the genre constellation at the top. Tapping a star shows the books in that genre.
3. Below it, one card for each idea: pace, finish date, goal odds, variety and book tower. Swipe a card or tap "Show the working" to turn it over and see the sum with the reader's own numbers.
4. Use the same minimum amounts of data as the website, with "Read a few more days and this star will appear."
5. Give every chart a text version for screen readers.
6. Keep the last numbers on the phone and show "Updated yesterday" when offline.

Compare each number with the website for the same reader. They must match.
```

### 16. Phone-sized maths

Laravel and app work.

```text
Add four new statistics to ReadingStatsService, the API and the app.

1. Reading hour: the circular average of session times in the reader's timezone. Also work out how spread out they are: R = length of the average arrow, from 0 to 1. If R is below 0.3, say "You read at all hours" instead of giving a time. Show it as a 24-hour dial with a dot for each session.
2. Reading speed: pages per minute from timed sessions. Use the median, and ignore sessions under 3 minutes. Show it for each book too, so readers can see which books are slow and rich.
3. "I have 20 minutes": the reader picks 10, 20, 30 or 45 minutes and a number of pages. Look at their past timed sessions, and give the share in which they read fast enough. For example, 14 pages in 20 minutes needs 0.7 pages a minute. If 7 of 10 sessions reached that, the chance is 70%.
4. Rhythm: standard deviation / average of pages per day over the last 28 days, days off included. Below 0.8 is a River, 0.8 to 1.6 is Rain, and above 1.6 is a Thunderstorm. Say clearly that none is better.

Show rhythm after 14 days. Show speed only after 5 timed sessions, and the 20-minute card after 10. Never compare a reader's speed with other people's.

Test: the five times in the reminders prompt give 23:36, speeds of 0.62, 0.71, 0.78, 0.80, 0.83, 0.55, 0.90, 0.74, 0.68 and 0.86 give a 70% chance for 14 pages in 20 minutes, and one very long session does not change the median much.
```

### 17. Map

Needs web prompt 12.

```text
Build the map on the Explore tab to match docs/mobile-mockups/map.jpg.

1. Use the genre groups and islands from the same config file as the website, through the API.
2. The map is a winding route that scrolls up and down. Islands grow with 1, 3, 6 and 10 finished books. Unread groups are under fog.
3. Tap an island to see its books in a sheet, and one book to try next.
4. When a finished book opens a new island, play the fog clearing once, the next time the reader visits the map.
5. The boat sits at the group of the last finished book.
6. Add a "Show as a list" button.

It must scroll smoothly with all 12 islands. Draw only the ones near the screen.
```

### 18. Fate cards you can shake

Needs web prompt 13.

```text
Build fate cards on the Explore tab to match docs/mobile-mockups/fate.jpg.

1. Show three face-down cards: Safe Path, Side Quest and Wild Magic. Tap one to turn it over.
2. The server chooses the book and sends the real odds. Show them on the card.
3. Shake the phone to draw again, or tap "Draw again". Use the accelerometer, wait 1.5 seconds between shakes, and listen only while this screen is open, so walking does not set it off.
4. Add a vibration and a short card sound. Follow the phone's silent mode and the app's sound setting.
5. "Start reading" sets the book to Currently Reading and opens the campfire.
6. Handle no books on the list, one book, and no internet.

Test that a normal walk with the phone in hand does not draw a card.
```

### 19. Sprouts, acorns, quests and runes

Needs web prompts 5, 15 and 16.

```text
Bring the small daily fun to the phone. Use the same data as the website.

1. The reader's sprout lives on Home. Tap it for a little reaction. Long-press to rename it. It naps at night and never gets sad.
2. Hatching: the reader taps the egg three times and it cracks, with vibrations. This happens once.
3. Show acorns on the Me tab with a list of where they came from. The server gives acorns, never the app.
4. Today's quest can be marked done in one tap. It is always optional.
5. Rune of the day on the Explore tab, with large letter keys made for thumbs. The answer is checked on the server.
6. Reading room decorations bought on the website should appear on the phone shelf, if that feature exists.

No mystery boxes, no real money, and no timers that push people to come back.
```

## Make and share

### 20. Journal on the phone

Needs web prompt 17.

```text
Build the journal to match docs/mobile-mockups/journal.jpg. It must open the same pages as the website.

1. First check how journal_pages stores the layout. Website pages are wide spreads and phones are narrow, so show one page at a time, and never change the layout just by opening it.
2. Move with one finger, and resize and turn with two. Use Gesture Handler and Reanimated.
3. Add stickers, notes, tape, photos and finger drawing. Include undo and redo.
4. Also add buttons for bigger, smaller, turn, forward, back and delete, for people who cannot use two fingers.
5. Photos come from the camera or the gallery. Use the system photo picker, so the app does not need access to all photos. Make them smaller and remove location data before sending.
6. Save on the phone first, then send. If the page was changed somewhere else, keep both versions and let the reader choose.
7. Pages are private.

Test: edit on the phone, then on the website, then offline on the phone.
```

### 21. Pressed flowers with the camera

Needs web prompt 19.

```text
Let readers save a line they love by taking a picture of it.

1. From the book page, tap "Press a flower" and take a picture of the page.
2. Read the words on the phone itself with an on-device text recognition package. Check which one works with our Expo version and tell me your choice first. It will need a development build.
3. The reader highlights the line they want and corrects any mistakes. The limit is 300 characters. Then they choose a flower and the page number.
4. Delete the picture straight away. Never send it to the server.
5. Always allow typing instead.
6. Flowers appear on the seed spiral at the right page, and in the Garden on the Me tab.
7. "Share as picture" makes a card with the quote, title and author.

Flowers are private unless shared. Test a curved page, poor light, and a language other than English.
```

### 22. Your year in leaves

```text
Build the year in review to match docs/mobile-mockups/year.jpg.

1. Six cards to swipe through: books and pages, the tree of the year, the genre constellation, the reading hour, the book tower, and one surprising fact.
2. All numbers come from the API, for the reader's own calendar year and timezone.
3. The last card is a picture to share, 1080 by 1920. Make it with react-native-view-shot and open the phone's share menu.
4. "Hide my name" is easy to find. Never include notes, moods or private quotes.
5. Offer it from 10 December to 31 January, and always from the Me tab for past years.
6. For a reader with only one or two books, make it just as warm. Never compare them with others.

Test with 0, 1, 14 and 200 books, and with a book finished at 23:30 on 31 December in Asia/Colombo.
```

## Together

### 23. Campfire with friends

Needs web prompts 21 and 22.

```text
Add shared campfires to the Read tab. Do not start until privacy and blocking work on the server.

1. The host makes a room and shares a link or a QR code. Both stop working after 30 minutes. Scanning the code opens the app in the right room.
2. Only approved followers can join, up to 8. The server checks this every time.
3. Use the same Laravel Reverb rooms as the website, so phone and web readers sit at one fire. Sign in to private channels with the reader's token.
4. Each reader appears as their sprout. No chat, only a wave at the start and end.
5. Book titles are hidden unless each reader allows it.
6. When a phone locks, the reader stays by the fire. If the connection drops, the timer continues, and the app joins again quietly.
7. If someone does not have the app, the link opens the website.

Test with two phones and one browser, a blocked reader, an old link, and flight mode in the middle.
```

### 24. Taste twins and clubs

Needs web prompts 23 and 24.

```text
Bring the group features to the phone, using the same server rules as the website.

1. On a reader's profile show the two overlapping circles, the shared books and one suggestion.
2. Clubs on the Explore tab: a path with each member's sprout, comments by page, and a button to start a shared campfire.
3. Hidden comments must never be sent to the phone. Only send how many are waiting, and at which page.
4. Add push notifications only for things friends do: an invite, or comments the reader has just unlocked. Each kind can be turned off. Never include the comment text, because it could be a spoiler.
5. Report, block, leave and remove work everywhere.

Remote push needs a development build and setup for Android and Apple. Guide me through it, and keep the keys out of git.
```

## Get it onto phones

### 25. Final check

Run this after every few prompts, and once before release.

```text
Check the whole app. Do not add features.

1. Run the Laravel tests, the app tests, the TypeScript check and the linter.
2. Go through every screen on a small phone (360 points wide), a large phone and a tablet. Look for cut-off words, things under the notch, and buttons covered by the tab bar or keyboard.
3. Set the text size to the largest and turn on Reduce Motion. Then use the main screens with TalkBack.
4. Use the app for 10 minutes with slow internet and with none. Nothing the reader saved may be lost.
5. Check that it opens quickly, scrolls smoothly on a cheap Android phone, and does not drain the battery during a 45-minute campfire.
6. Try to reach another reader's private journal, flowers and profile through the API.
7. Search the app and git history for keys and tokens. Check that logs contain no personal details.
8. Compare each screen with docs/mobile-mockups.

Fix what you find, then list: what was wrong, what you fixed, what is still open, and what only I can test on a real phone.
```

### 26. Prepare for the app stores

```text
Help me get the app ready for Google Play first, and the Apple App Store later. Check the current rules on the official Google and Apple pages before you advise me, because they change.

1. The API must be on a real server with https. Tell me what is still needed for that. Do not deploy anything without asking me.
2. Make the app icon, splash screen and store pictures from our own drawings. Do not use real book covers in them.
3. Write the store description, a privacy policy draft and the answers for the data forms. Base them on what the code really collects. I will check them.
4. Check: account deletion in the app and on the web, report and block, age rating, permissions with clear reasons, and a test account for the reviewers.
5. Set up EAS builds for testing and release. Explain where the signing keys are kept and how to back them up.
6. Google may ask new personal accounts for a closed test with at least 12 people for 14 days in a row. Make me a simple plan and a message to send to testers.
7. Give me a checklist in order, marked "Claude can do" or "Only you can do".

Do not submit anything to a store. I will do that myself.
```
