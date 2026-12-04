<?php
declare(strict_types=1);

final class Editorial
{
    public static function today(?DateTimeImmutable $date = null): array
    {
        $date = ($date ?? new DateTimeImmutable())->setTimezone(new DateTimeZone('America/New_York'));
        $days = [
            ['Keep one evening clear', 'Put one evening with no errands or appointments on the family calendar. Leave it open for whatever you actually feel like doing.'],
            ['Make the walk a scavenger hunt', 'Pick three things to spot on a short walk with the kids: something blue, something that moves and something that makes you laugh.'],
            ['Set out tomorrow’s first step', 'Put one thing you need tomorrow by the door tonight. Make it the thing you usually have to go back for.'],
            ['Take coffee somewhere different', 'Bring your usual coffee to a bench or balcony. Stay long enough to finish it before checking your phone.'],
            ['Make the table a team effort', 'Let everyone pick one small part of dinner: a song, a side dish or a question to ask at the table.'],
            ['Plan a weather backup', 'For a South Florida outing, pick an indoor alternative and agree on when you’ll make the call. Check the forecast before leaving.'],
            ['Send the simple invitation', 'If you want to see a friend, suggest one place and one time. A short walk together counts.'],
        ];
        [$title, $body] = $days[(int) $date->format('N') - 1];
        return ['id' => 'tip:' . $date->format('Y-m-d'), 'date' => $date->format('Y-m-d'), 'title' => $title, 'body' => $body];
    }

    public static function activities(): array
    {
        return [
            ['id'=>'activity:waterfront-sketch','category'=>'mom-kids','area'=>'Broward','title'=>'A waterfront sketchbook morning','body'=>'Bring paper and pencils to a waterfront park. Each of you sketches one thing the other didn’t notice.'],
            ['id'=>'activity:library-picks','category'=>'mom-kids','area'=>'Miami-Dade','title'=>'Pick a book for each other','body'=>'Visit your local library. Let your child pick you a book, and pick one for them. Take turns reading a page at home.'],
            ['id'=>'activity:family-picnic','category'=>'family','area'=>'Palm Beach','title'=>'A family picnic by the water','body'=>'Pack a picnic with something chosen by everyone. Pick a shaded spot and check the park’s hours and the weather before leaving.'],
            ['id'=>'activity:neighborhood-photos','category'=>'family','area'=>'South Florida','title'=>'Make a neighborhood photo album','body'=>'Take a walk and photograph five details you pass every week. At home, let everyone pick their favorite.'],
            ['id'=>'activity:quiet-coffee','category'=>'solo','area'=>'Broward','title'=>'A slow coffee and a book','body'=>'Choose a quiet spot near the water, take a book and give yourself time to finish a chapter without a fixed agenda.'],
            ['id'=>'activity:gallery-hour','category'=>'solo','area'=>'Miami-Dade','title'=>'One hour at a gallery','body'=>'Choose a local gallery, look up its hours and pick one piece to spend an unhurried ten minutes with.'],
        ];
    }

    public static function keys(): array
    {
        return [self::today()['id'], ...array_column(self::activities(), 'id')];
    }

    public static function enabled(): bool
    {
        return setting('WATERFRONT_ENV') === 'local' || setting('WATERFRONT_EDITORIAL_ENABLED') === '1';
    }
}
