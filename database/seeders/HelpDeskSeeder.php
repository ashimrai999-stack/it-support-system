<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class HelpDeskSeeder extends Seeder
{
    public function run(): void
    {
        // Sample contact details. The admin changes them at Help Desk > Contact details.
        $contact = [
            'help_phone' => '021-000000, 9800000000',
            'help_email' => 'helpdesk@example.com',
            'help_hours' => 'Sun - Fri, 10:00 AM - 5:00 PM',
            'help_location' => 'Head Office, 2nd floor',
        ];

        foreach ($contact as $name => $value) {
            Setting::firstOrCreate(['name' => $name], ['value' => $value]);
        }

        $articles = [
            [
                'title' => 'The printer is not printing',
                'category' => 'Printer',
                'visibility' => 'public',
                'body' => "1. Check that the printer is switched on and has paper.\n2. Make sure the cable or the Wi-Fi connection is working.\n3. Cancel any stuck print jobs and try again.\n4. Restart the printer and your computer.\n\nStill not working? Create a ticket and tell us the printer name.",
            ],
            [
                'title' => 'My internet or Wi-Fi is not working',
                'category' => 'Network',
                'visibility' => 'public',
                'body' => "1. Check that Wi-Fi is turned on, or that the network cable is plugged in.\n2. Disconnect and connect to the network again.\n3. Restart your computer.\n4. Ask a colleague whether their internet works.\n\nIf nobody has internet, call the help desk right away.",
            ],
            [
                'title' => 'My password is not working',
                'category' => 'Accounts',
                'visibility' => 'public',
                'body' => "1. Check that Caps Lock is off and that you typed your full email address.\n2. Passwords are case sensitive.\n3. After several wrong attempts the login is blocked for a minute, so wait and try again.\n\nIf you still cannot sign in, contact the help desk. The administrator can set a new temporary password for you.",
            ],
            [
                'title' => 'How to request new software',
                'category' => 'Software',
                'visibility' => 'internal',
                'body' => "1. Create a ticket and choose the category Software.\n2. Write the name of the program and why you need it.\n3. Your manager may be asked to approve it.\n\nInstallation is done by the IT team. Please do not install software yourself.",
            ],
        ];

        foreach ($articles as $data) {
            Article::firstOrCreate(['title' => $data['title']], $data + ['is_published' => true]);
        }
    }
}
