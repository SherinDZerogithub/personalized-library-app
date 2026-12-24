# Prompts for building Leaf

Paste one prompt at a time into Claude in VS Code, in this order. Check the site and save your work with a git commit before the next one. The design is in Leaf-Enchanted-Library-Plan.docx and the pictures are in the mockups folder.

## Start here

### 1. Set up the project rules

Run this once, before anything else. It saves the rules so you don't have to repeat them.

```text
Read docs/Leaf-Enchanted-Library-Plan.docx if you can open it, look at every picture in docs/mockups, and read routes/web.php, app/Http/Controllers, app/Models and resources/views.

Then create a CLAUDE.md file in the project root with these rules:
- This is a Laravel 11 app with Blade, plain CSS and plain JavaScript, built with Vite. Do not add React, Vue or Tailwind.
- The design is a storybook forest. The pictures in docs/mockups show the target. The code that drew them is in docs/mockups/source, and its SVG functions in lib.js can be reused.
- Colours: night pine #164A45, pond #2D7F7C, lantern #FFC94A, foxglove #D8487F, toadstool #D4452F, mist #E4EEE2, ink #16302B. Lantern yellow is only for buttons and achievements.
- Fonts: Fraunces for headings with font-variation-settings "SOFT" 100, "WONK" 1. Karla for all other text. Shantell Sans only for things readers write and for quests.
- Buttons use plain words, like "Save page".
- Web only for now. It must work from 1024px to 1920px wide.
- Every animation must stop when prefers-reduced-motion is on. Everything must work with a keyboard, and text must be easy to read against its background.
- Never delete reader data in a migration. Add a feature test for each new feature.

Do not change anything else yet. Finish by telling me how to run the app and the tests.
```

### 2. Fix what is broken

Step 1 of the build plan.

```text
Fix these bugs. Do not redesign anything yet.

1. resources/css/app.css has ".cover>span,.mini-cover{font:600 62px ...}". It also enlarges .cover-badge and .cover-rating. Make the 62px size apply only to the placeholder letter.
2. In resources/views/library.blade.php the collection's <article class="book-card tone-X"> colours the whole card, so its text is hard to read. Keep the tone on the cover only.
3. On the home page the avatar "S" is a tiny blue letter because the CSS targets ".profile > span" but the span is inside a link. Make it a round avatar again.
4. In library.blade.php, the "View ...'s shelf" link ends with broken characters. Replace them with a proper right arrow and save the file as UTF-8.
5. LibraryHelper::getReadingGoalProgress counts finished books from all years. Count only books finished this year.
6. In LibraryController::index the genre bubbles use withCount('books'), which counts every reader's books. Count only the signed-in reader's books, and hide genres with none.
7. User::getYearlyReadingProgressChartAttribute uses MONTH(), which fails on SQLite. Make it work on both SQLite and MySQL.
8. The home page says "AI-powered recommendations", but they are rule-based. Change the wording to "recommendations picked from your shelf".

Add tests for 5, 6 and 7. Run all tests and tell me the result for each number.
```

### 3. Start the reading diary

Step 2. Do this early, because reading history that isn't saved can't be recovered.

```text
Right now, saving a page number overwrites the old one, so reading history is lost. Add a reading diary.

1. Create a reading_sessions table and ReadingSession model: user_id, book_id, start_page, end_page, minutes (nullable), mood_word (nullable, max 30), read_at. Index user_id with read_at.
2. In LibraryController::update, when current_page goes up, save a session from the old page to the new page. If a book is marked finished and we know page_count, save the remaining pages too. If the page number goes down, treat it as a correction and save no session.
3. Update current_page and create the session in one database transaction.
4. Add a timezone column to users, default UTC. Set it from the browser on the reader's next visit, and check that it is a valid timezone.
5. Rebuild the reading streak from reading_sessions, using the reader's own midnight. Make it forgiving: the streak survives gaps of up to 3 days, and return an "embers" level from 0 to 3 showing how recently they read.
6. last_accessed_at is never filled in. Change everything that uses it, including the active readers lists in DashboardController and LibraryHelper, to use reading_sessions.

Write tests for: moving forward, going backwards, finishing a book, two saves in one day, a 2-day gap, a 4-day gap, and a reader whose timezone is Asia/Colombo.
```

## The new look

### 4. Build the shared theme and header

Step 3 starts here. Every screen after this uses it.

```text
Create the shared look for the whole site. Use docs/mockups/home.jpg for the header.

1. Put the colours, fonts, buttons and cards from CLAUDE.md into resources/css/app.css as CSS variables and classes. library.blade.php has a very long <style> block that repeats app.css. Move what is still needed into CSS files and remove the copy.
2. Rebuild resources/views/components/app-layout.blade.php with one header: Leaf logo, Home, Shelf, search, avatar menu with profile, settings and sign out. Only show links to pages that exist. We will add Map, Hearth, Journal and Observatory as they are built. Leave out the acorn count for now.
3. Make library, book-details, search-results, discovery-details, dashboard and the profile pages all use this layout, and delete their own headers.
4. Make reusable Blade components for the SVG drawings: hills, stars, mushroom, lantern and sprout. Copy them from docs/mockups/source/lib.js.
5. Make the sky change with the reader's local time: dawn, day, dusk and night.

Every page must still work: adding, editing, rating and removing books, search, follow and unfollow. Check them all, then list the files you changed.
```

### 5. Home page with the living tree

Matches the picture on page 1.

```text
Build the new home page to match docs/mockups/home.jpg. The drawing code is in docs/mockups/source/home.html.

1. Home stays at "/". Move the full collection, its filters and the Grid and Shelf views to a new "/shelf" route. Old links such as /?status=reading and /?genre=horror must redirect to the shelf with the same filter.
2. Draw the tree as SVG from the reader's real books. Finished is a gold leaf, reading is a lantern, paused is a cocoon, want to read is a pink bud, and did not finish is a fallen leaf on the ground. Use the user id as the random seed, so each reader's tree is different but never changes shape by itself.
3. Every item on the tree is a link to its book, shows the title on hover and on keyboard focus, and has a text label for screen readers. With more than 40 books, show the newest 40 and a link to the shelf.
4. Show "Pick up where you stopped" for the book read most recently, using reading_sessions.
5. Show one small daily quest from a list of about 30. It should be the same all day, and optional.
6. Put trending books, similar readers and recommendations lower down the page.
7. For a new reader with no books, show a seedling and an "Add your first book" button.

Take a screenshot and compare it with the mockup before you finish.
```

### 6. The shelf inside the tree

```text
Build the shelf page at /shelf to match docs/mockups/shelf.jpg. The drawing code is in docs/mockups/source/shelf.html.

1. Show books as spines standing on wooden shelves, grouped by status. Spine width comes from page_count, with a sensible smallest and largest width, and a normal width when it is missing.
2. Shrink long titles to fit, then shorten them with "...". Text must never run off the spine.
3. A ribbon shows how far through the book the reader is.
4. Hovering or focusing a spine tips it forward and shows a small card with title, author, status and an "Open book" button.
5. Add views: Spines, Covers, By colour, By mood and By height. Remember the reader's choice. By mood uses the mood words in reading_sessions.
6. Keep adding, editing, rating and removing books working here.
7. Let readers drag spines into their own order and save it. Add a "Move left / Move right" option so it also works without a mouse. Check on the server that every book belongs to that reader.
8. When a shelf is full, wrap to a new one. Test with 0, 11 and 200 books.
```

### 7. Book page with the seed spiral

```text
Redesign resources/views/book-details.blade.php to match docs/mockups/book.jpg. The drawing code is in docs/mockups/source/book.html.

1. Draw one seed for every page: angle = n x 137.508 degrees, distance = c x sqrt(n). Read pages are gold, the current page is red, and the rest are small outlines. Use a canvas if there are more than 1,500 pages.
2. When the reader saves a new page, fill the new seeds one by one in under 1.5 seconds. Save without reloading, but keep the normal form working if JavaScript is off.
3. If the page count is missing, let the reader type it in and hide the spiral until they do.
4. Finishing a book is the one big moment: a leaf turns gold, falls, and a message says it is now on the tree.
5. Keep status, rating, notes, about this book, readers who have it, similar books and remove.
6. Leave a space for "When you'll finish" and "Make a prophecy". Do not show empty boxes for them yet.

Add a text version for screen readers: "Page 200 of 768, 26% read".
```

### 8. Search, profile, sign in and small pages

```text
Give the remaining pages the new look, using the shared layout and drawings. There are no mockups for these, so follow the style of the others.

1. search-results and discovery-details: covers on a market stall under a striped awning, with a one-press "Add to shelf" button that uses Want to Read. Keep a way to choose another status.
2. profile/show: the reader's tree at the top, then finished books, followers and following.
3. auth/login and auth/register: a round door in the tree trunk with the form beside it. The door opens after a successful sign-in, and must not slow it down.
4. profile/edit: name, bio, yearly goal and timezone.
5. Add a 404 page with a lost sprout and a link home, and friendly empty states for search and shelves.

Do not change how sign-in or passwords work. Check that error messages still show next to the forms.
```

## The maths

### 9. The Observatory

Step 4. It replaces the old dashboard.

```text
Build the Observatory at /observatory to match docs/mockups/observatory.jpg, and redirect /dashboard to it. Add it to the main menu. The drawing code is in docs/mockups/source/observatory.html, but its numbers are samples. Use only the reader's real data.

Create app/Services/ReadingStatsService.php with one method for each of these:
1. Pace: pages per day including days with no reading, smoothed with pace = 0.2 x today + 0.8 x yesterday's pace.
2. Finish date: replay the last 30 days, days off included, in random order 5,000 times until the pages left are covered. Return the 10th, 50th and 90th percentile. If the reader has read nothing recently, return nothing instead of looping forever.
3. Goal odds: rate = books finished this year / days passed, lambda = rate x days left, and the Poisson chance of finishing at least as many as are still needed. Show nearby goals too.
4. Variety: e to the power H, where H = -sum(p x ln p) over the genres of finished books. If a book has several genres, share it equally between them.
5. Book tower: height from page counts, using 0.05 mm per page plus 3 mm for covers, compared with a fun object.
6. Reading clock: pages by hour of day in the reader's timezone.

Show the genres as a constellation with a fun name. Each card has a "Show the working" button that explains the sum in simple words with the reader's own numbers.
Show forecasts only after 7 different reading days, and goal odds only after 3 finished books. Until then say "Read a few more days and this star will appear."
Add the finish range to the book page. Move the yearly goal form here.

Test each formula. Known answers: with 14 books finished in 243 days, 122 days left and 10 needed, the odds are about 17%. With genre counts 5, 4, 2, 2 and 1, variety is about 4.35.
```

### 10. Fair ratings and rare books

```text
Add two small statistics to the site.

1. Fair rating: (votes x book average + 5 x site average) / (votes + 5). Work out votes and averages from book_user.rating. Use it wherever books are ranked by rating, and show it on the book page with the number of ratings. If nobody has rated the book, say "No ratings yet".
2. Rarity: -log2(owners / all readers). On the shelf, give a small sparkle to books that score 3 or more, and explain it on the book page: "Only 1 in 8 readers has this". Do not show rarity until the site has at least 8 readers.

Avoid running one database query per book. Test: one 5.0 rating with a site average of 3.6 gives about 3.83, and 1 owner out of 8 readers gives 3.
```

### 11. Six steps between two books

```text
Add a page at /paths called "Six steps between books". The reader picks two books and the app finds the shortest path between them.

Two books are connected if they share an author, a genre, or a reader. Use breadth-first search with a limit of 6 steps, and load the connections in groups so it stays fast. Only use a shared reader if that reader's profile can be seen by the person looking, and say "a reader" instead of the name.

Show the path as stars joined by a line, with the reason on each line, such as "same author" or "both horror". If there is no path within 6 steps, say so and suggest another book. Link to it from the Observatory. Test a direct link, a 3-step path, no path, and the same book chosen twice.
```

## Things to play with

### 12. The map of genres

Step 5 starts here.

```text
Build the map at /map to match docs/mockups/map.jpg, and add it to the main menu. The drawing code is in docs/mockups/source/map.html.

1. Each genre group is an island: horror, fantasy, contemporary, adventure, general fiction, sci-fi, mystery, romance, classics, history, non-fiction and children's. Google Books genres are messy, so put the mapping in a config file and send unknown ones to general fiction.
2. An island grows and gains details at 1, 3, 6 and 10 finished books. Genres with no finished books are covered in fog, which clears after the first one.
3. A dotted route joins finished books in the order they were finished.
4. Clicking an island opens the shelf filtered to that group. Remove the old row of genre bubbles.
5. Suggest one "Next landing" from the reader's want-to-read list, choosing a foggy island first.

Also give a plain list of islands and counts below the map for screen readers and keyboard users.
```

### 13. Fate cards

```text
Replace "Surprise me" with fate cards. The reader sees three face-down cards and turns over one:
- Safe Path favours genres they have rated 4 or 5.
- Side Quest favours books that have waited longest on their list.
- Wild Magic favours genres they have never finished.

Only pick from want-to-read books. Give each book a weight, choose with those weights on the server, and always leave every book some chance. After the card flips, show the book, its real odds as a percentage, and "Start reading" and "Draw again" buttons.

With no want-to-read books, invite the reader to add one. With only one, say it was destiny. Test that the odds add up to 100% for each card, and that Safe Path still works when nothing has been rated.
```

### 14. Prophecies

```text
Add prophecies to the book page, in the space beside the seed spiral. See docs/mockups/book.jpg.

1. While reading a book, a reader can guess: the star rating they will give, whether they will finish by a date they choose, and how the story ends in a private note. For the finish date they also say how sure they are, from 50% to 100%.
2. Guesses are locked once made, and nobody else can see them.
3. When the book is finished, or the date passes, show what they guessed next to what happened. Score the finish guess with (how sure - what happened) squared, where happened is 1 or 0. For the rating, show how many stars away they were.
4. In the Observatory, add a "Fortune teller" card with their average score and a plain sentence, such as "You tend to be too sure of yourself". Show it after 5 finished prophecies.

Use a prophecies table and a daily scheduled command for dates that have passed. Test 80% sure and right = 0.04, 80% sure and wrong = 0.64.
```

### 15. Acorns and sprouts

```text
Add two linked features: acorns to earn, and a creature called a sprout.

Acorns:
1. Create acorn_entries: user_id, amount, reason, source_type, source_id. The balance is always the sum. Never store a total by itself.
2. Give 1 acorn per 10 pages read, up to 10 a day, and 20 for finishing a book. Each book pays only once, and the same page cannot be paid for twice, even if the reader lowers the page number and raises it again.
3. Show the count in the header. Acorns can never be bought with money, and there are no mystery boxes.

Sprouts:
1. A new reader gets an egg with their first book. It hatches when they finish a book, and the main genre decides its colour and ears.
2. The reader names it. It grows at 3, 10 and 25 finished books, and appears on the home page and the shelf.
3. It never gets sick, sad or dies if the reader takes a break. It naps, and wakes up happy.
4. If a reader stops on a prime-numbered page, it does a short dance.

Draw it with the sprite function in docs/mockups/source/lib.js. Existing readers with finished books should start with a hatched sprout. Test that acorns cannot be earned twice.
```

### 16. Rune of the day

```text
Add a daily puzzle at /rune. Everyone gets the same short quote in code each day.

1. Store about 60 short quotes from books that are out of copyright, with title and author. Check each one is a real quote from that book, and leave out any you are not sure about.
2. Change the cipher every week: Caesar shift, reversed alphabet, a number for each letter, then a keyword cipher. Explain that week's cipher in one friendly sentence.
3. The reader types letters to replace the coded ones. Two hints are allowed. Ignore capital letters and punctuation when checking.
4. Check the answer on the server, and do not send it to the browser early.
5. Solving gives 5 acorns once a day and shows which book the quote is from, with an "Add to shelf" button.

Link to it from the home page. Test each cipher, a wrong answer, and solving twice.
```

## Things to make

### 17. The scrapbook journal

Step 6 starts here.

```text
Build the journal to match docs/mockups/journal.jpg. The drawing code is in docs/mockups/source/journal.html. Put the list at /journal, in the main menu, and one open scrapbook for each book at /journal/{book}.

1. Readers can add stickers, tape, notes and photos, then drag, resize, rotate, layer and delete them. Include undo.
2. Save the layout as JSON in a journal_pages table. Save automatically, show "Saved", and do not lose work if the connection drops.
3. Offer a few starters: "Three words for a friend", "How it felt" and "Characters I'd invite to tea".
4. Everything must also work with a keyboard: select an item, then move it with the arrow keys.
5. Pages are private. Only the owner can open them, checked with a policy. Add "Save as picture".
6. Photos: only JPG, PNG or WebP, up to 5 MB. Check the real file type, remove location data, and store them privately.
7. Clean and escape all text, and check the JSON on the server, so nobody can put code into a page.

Start with the stickers in lib.js. Test that another reader cannot open a page or its photos.
```

### 18. Draw your own cover

```text
Add a simple drawing pad so readers can redraw a book's cover. Open it from the book page and the journal.

1. A canvas in the shape of a book cover with brush, eraser, fill, 12 colours, 3 brush sizes, undo and clear. It must work with a mouse, pen or touch.
2. Save as PNG, up to 2 MB, checked on the server. The reader can replace or delete their drawing.
3. They can choose to use it as the cover on their own shelf. It must never change the cover for other readers.
4. Private at first. If they share it, only approved followers can see it, and they can leave one flower each. Show no rankings.

Do not add sharing until the "Keep young readers safe" prompt is done. If it is not done yet, build only the private part and tell me.
```

### 19. Pressed flowers and soundtracks

```text
Add two small things readers can leave inside a book.

Pressed flowers: on the book page, choose a page number, pick one of six flowers, and add a short quote (up to 300 characters) and a note. Show them as flowers on the seed spiral at the right page, and collect them all in a garden at /garden, grouped by book. They are private.

Chapter soundtracks: add a chapter name and a song link. Accept only https links from Spotify, YouTube and Apple Music. Show the title the reader typed and open the link in a new tab. Do not load players from those sites on the page.

The page number must be between 1 and the book's page count. Let readers edit and delete both. Test that nobody can see or change another reader's flowers or songs.
```

### 20. Decorate the reading room

```text
Let readers decorate their shelf with acorns.

1. Create a list of about 24 items in a config file, with name, price and drawing: plants, mushrooms, lamps, rugs, frames, a cat and so on. Draw them as SVG in the style of docs/mockups/shelf.jpg.
2. Add a small shop panel to the shelf page. Always show the price and exactly what the reader will get.
3. Save bought items and their positions in reader_items. Items can be dragged to free places on the shelf, or moved with the keyboard, and put away again.
4. Buying must happen in a database transaction that checks the balance on the server, so quick double clicks cannot buy twice or go below zero.
5. Existing readers start with one free mushroom.

Test buying with enough acorns, with too few, and two purchases at the same moment.
```

## Reading together

### 21. Keep young readers safe

Step 7. Do this before any other feature in this group.

```text
Before we add group features, make the site safer. At the moment any signed-in reader can open anyone's profile.

1. Add profile visibility: "Only me", "Followers I approve" and "All readers". New accounts start with "Followers I approve". Move existing accounts to it too, and show them a message explaining the change.
2. Following a private reader sends a request that they can accept or decline. Keep current followers.
3. Add blocking. It removes following both ways and hides both readers from each other everywhere.
4. Add reporting for profiles, with a reason, saved in a reports table. Add an admin-only page to read reports.
5. Apply visibility everywhere readers appear: home, book pages, follower lists, search and recommendations. Counts may include private readers, but names may not. Put the rule in one policy and one query scope.
6. Ask for a birth year when someone creates an account, and stop readers under 13 from joining. Say this clearly. This does not replace legal advice.

Write tests for every place a private or blocked reader could still appear by mistake.
```

### 22. The Hearth

```text
Build the Hearth at /hearth to match docs/mockups/hearth.jpg, and add it to the main menu. The drawing code is in docs/mockups/source/hearth.html.

First, reading alone:
1. Choose a book and 10, 25 or 45 minutes. The fire burns down as time passes. Work out the time left from the server's start time, so refreshing or switching tabs does not break it.
2. Background sounds with volume sliders: fire, rain and owls. Use sound files that are free to use, and record where they came from. Nothing plays until the reader presses play.
3. At the end, ask for the page reached and one mood word, and save them with the minutes in reading_sessions.

Stop there, let me try it, and continue only when I say so. Then reading together:
4. Use Laravel Reverb, which is already in composer.json. It still needs setting up, including Laravel Echo in the browser.
5. The host invites approved followers with a link that expires. Up to 8 readers, shown as their sprouts. No chat, only a wave at the start and end.
6. Show another reader's book title only if they allow it.
7. If the live connection fails, the timer must keep working.

Test that people who were not invited, or are blocked, cannot join.
```

### 23. Taste twins

```text
Show how alike two readers' shelves are.

1. Overlap = shared books / (my books + their books - shared books). Do not count did-not-finish books.
2. On a reader's profile, draw two overlapping circles with the number of shared books, the percentage, and the shared covers.
3. On the home page, sort "Readers with tastes like yours" by overlap. Leave out readers with fewer than 3 books.
4. Add a line such as "You own 3 of Zoro's 4 books", and suggest one book they rated 4 or 5 that you don't have.

Follow the privacy and blocking rules everywhere. Avoid one query per reader. Test: 11 books and 4 books with 3 shared gives 25%.
```

### 24. Campfire club

```text
Add small book clubs for 2 to 8 friends reading the same book.

1. A reader starts a club from a book page and invites approved followers. Members can leave at any time, and the host can remove someone or close the club.
2. Show each member's sprout on a path from page 1 to the end. Members can hide their exact page.
3. Comments belong to a page number. A comment stays hidden until the reader reaches that page. Do this on the server: never send the hidden text to the browser, only "2 comments waiting at page 120".
4. The reading can use different editions, so compare by percentage when page counts differ.
5. Members can report a comment, and the host can delete it. Blocked readers cannot be in the same club.
6. Add a button to start a shared Hearth session.

Test spoiler hiding carefully, including through page source and any JSON address.
```

### 25. Story chain

```text
Add a small writing game for 2 to 8 approved followers.

1. The host starts a story with one sentence and chooses 6, 10 or 14 turns.
2. On their turn, each player sees only the sentence just before, and adds one of up to 200 characters. Enforce the turn order and hidden sentences on the server.
3. If someone takes longer than 2 days, their turn is skipped.
4. At the end, show the whole story on a scroll with everyone's names, and let each player save it to their journal.
5. Players can leave or report. The host can delete the story. Follow the blocking rules.

Test playing out of turn, a skipped turn, and trying to read hidden sentences early.
```

## Finish

### 26. Final check

Run this after every few prompts, and once at the very end.

```text
Check the whole site as a new reader and as a reader with 200 books. Do not add features.

1. Run all tests and the production build (npm run build).
2. Open every page at 1024, 1440 and 1920 pixels wide. Compare with docs/mockups and look for overlapping text, cut-off titles and strange characters.
3. Use the main pages with only a keyboard, and with reduced motion switched on.
4. Check that text contrast is at least 4.5 to 1.
5. Try to open another reader's private journal, flowers, prophecies and profile by typing the address.
6. Look for pages that run one database query per book, and fix them.
7. Cache::flush() in LibraryController clears the cache for everyone. Clear only what changed.

Fix what you find, then give me a short list: what was wrong, what you fixed, and what is still open.
```
