<?php
namespace App\Services;

final class WaterfrontExperiences
{
    public static function all(): array
    {
        return [
            "mimosa-cruise" => [
                "name" => "The Mimosa Cruise",
                "line" =>
                    "Brunch with friends on the waterways of Miami Beach.",
                "audience" => "For members · Miami Beach special edition",
                "text" =>
                    "Step onto a spacious motor yacht and join the women already gathered around the aft-deck table. Your host makes the introductions as brunch is served. Take your coffee forward, or stay over mimosas while waterfront gardens slip past.",
                "includes" =>
                    "Proposed program includes a hosted yacht cruise, seated brunch and a mimosa or zero-proof welcome drink.",
            ],
            "mother-daughter-spa" => [
                "name" => "The Mother & Daughter Spa Afternoon",
                "line" => "Two spa chairs, side by side.",
                "audience" =>
                    "For a member and her daughter · Partner club or spa",
                "text" =>
                    "Choose each other’s polish, settle into adjoining spa chairs and let the conversation wander. The afternoon includes a gentle hand treatment and a mini manicure for each of you, followed by tea and a mother–daughter portrait.",
                "includes" =>
                    "Ages, treatments and the spa will be confirmed with the operator before reservations open.",
            ],
            "mother-son-chefs-table" => [
                "name" => "The Mother & Son Chef’s Table",
                "line" => "Make the pasta. Taste it together.",
                "audience" => "For a member and her son · Hands-on lunch",
                "text" =>
                    "Tie your aprons and roll out a sheet of fresh pasta together. A VNV chef shows you how to stamp your first ravioli. When lunch is served, he gets to offer you the first bite of something you made as a team. Take your recipe card home and make it again.",
                "includes" =>
                    "A guided workshop, shared lunch and a recipe to take home. The invitation will confirm ages and dietary options.",
            ],
            "morning-terrace" => [
                "name" => "The Morning Terrace",
                "line" =>
                    "Waterfront yoga, followed by coffee with the women beside you.",
                "audience" => "For members · Wellness morning",
                "text" =>
                    "Lay your mat out on a shaded terrace overlooking the water. An instructor leads a gentle morning practice. Afterwards, your host brings everyone to one breakfast table. There’s time for coffee, a second cup and a proper introduction.",
                "includes" =>
                    "Proposed program includes a guided practice and a light breakfast.",
            ],
            "valentine-supper" => [
                "name" => "The Valentine Supper",
                "line" => "A candlelit table for you and your partner.",
                "audience" => "For a member and her partner · Seasonal dinner",
                "text" =>
                    "Come dressed for a date. You’ll be shown to a table for two, have time over dinner and hear the first notes of a live set as dessert arrives. Your host can take a portrait of the two of you before the evening ends.",
                "includes" =>
                    "The proposed edition includes dinner and live music.",
            ],
            "waterfront-gala" => [
                "name" => "The Waterfront Gala",
                "line" => "Black tie, live music and the dance you came for.",
                "audience" =>
                    "For members and invited partners · Signature evening",
                "text" =>
                    "Arrive together for the reception. Dinner opens into a candlelit ballroom, the band takes the stage and the floor fills slowly, one couple at a time. Stay for the last dance and a formal portrait by VNV Studio.",
                "includes" =>
                    "A reception, dinner, dancing and formal portrait are planned.",
            ],
        ];
    }
}
