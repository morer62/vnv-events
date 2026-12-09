param(
    [string]$SourceDirectory = (Join-Path $env:TEMP 'vnv-retro-party-source')
)

$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$work = Join-Path $env:TEMP 'vnv-retro-party-build'
$retroOut = Join-Path $root 'public/assets/video/production-films/v9'
$originalsOut = Join-Path $root 'public/assets/video/waterfront-launch/v2'
New-Item -ItemType Directory -Force -Path $SourceDirectory, $work, $retroOut, $originalsOut | Out-Null

$sources = @{
    dj = @{ id = '9003398'; file = 'dj-party-9003398.mp4' }
    dance = @{ id = '32122728'; file = 'dance-party-32122728.mp4' }
    photo = @{ id = '6982712'; file = 'photoop-6982712.mp4' }
    club = @{ id = '34940751'; file = 'club-34940751.mp4' }
    reception = @{ id = '12350372'; file = 'elegant-party-12350372.mp4' }
}
foreach ($source in $sources.Values) {
    $target = Join-Path $SourceDirectory $source.file
    if (-not (Test-Path $target)) {
        & curl.exe -L --fail --silent --show-error "https://www.pexels.com/download/video/$($source.id)/" -o $target
        if ($LASTEXITCODE -ne 0) { throw "Could not download Pexels video $($source.id)" }
    }
}
$partyPhoto = Join-Path $SourceDirectory 'party-room-29486087.jpg'
if (-not (Test-Path $partyPhoto)) {
    & curl.exe -L --fail --silent --show-error 'https://images.pexels.com/photos/29486087/pexels-photo-29486087.jpeg?auto=compress&w=1600' -o $partyPhoto
    if ($LASTEXITCODE -ne 0) { throw 'Could not download Pexels party photograph' }
}

$vf = 'fps=30,scale=1280:720:force_original_aspect_ratio=increase,crop=1280:720,setsar=1,format=yuv420p'
function Segment([string]$name, [string]$inputFile, [string]$start, [string]$duration, [bool]$still = $false) {
    $target = Join-Path $work "$name.mp4"
    if ($still) {
        & ffmpeg -hide_banner -loglevel error -y -loop 1 -framerate 30 -i $inputFile -t $duration -an -vf $vf -c:v libx264 -preset medium -crf 23 -pix_fmt yuv420p -threads 2 $target
    } else {
        & ffmpeg -hide_banner -loglevel error -y -ss $start -i $inputFile -t $duration -an -vf $vf -c:v libx264 -preset medium -crf 23 -pix_fmt yuv420p -threads 2 $target
    }
    if ($LASTEXITCODE -ne 0) { throw "Could not render segment $name" }
    return $target
}
function JoinSegments([string]$name, [string[]]$paths) {
    $list = Join-Path $work "$name.txt"
    $paths | ForEach-Object { "file '$($_ -replace '\\','/')'" } | Set-Content -Path $list -Encoding ascii
    $target = Join-Path $work "$name.mp4"
    & ffmpeg -hide_banner -loglevel error -y -safe 0 -f concat -i $list -c copy $target
    if ($LASTEXITCODE -ne 0) { throw "Could not join $name" }
    return $target
}

$oldRetro = Join-Path $root 'public/assets/video/production-films/v8/retro-glam.mp4'
$oldOriginals = Join-Path $root 'public/assets/video/waterfront-launch/original-experiences.mp4'
$dj = Join-Path $SourceDirectory $sources.dj.file
$dance = Join-Path $SourceDirectory $sources.dance.file
$photo = Join-Path $SourceDirectory $sources.photo.file
$club = Join-Path $SourceDirectory $sources.club.file
$reception = Join-Path $SourceDirectory $sources.reception.file

# Lead with a real room and guests; keep every following shot inside an actual party or photo set.
$retroClips = @(
    (Segment 'retro-01-room' $partyPhoto '0' '5' $true),
    (Segment 'retro-02-dj' $dj '2' '7'),
    (Segment 'retro-03-dance' $dance '1' '5'),
    (Segment 'retro-04-photo-op' $photo '3' '5'),
    (Segment 'retro-05-club' $club '0' '6'),
    (Segment 'retro-06-reception' $reception '6' '6'),
    (Segment 'retro-07-dj' $dj '14' '8'),
    (Segment 'retro-08-dance' $dance '5' '7'),
    (Segment 'retro-09-room' $partyPhoto '0' '5.4' $true)
)
$retroSilent = JoinSegments 'retro-silent' $retroClips
$retroFilm = Join-Path $retroOut 'retro-glam.mp4'
& ffmpeg -hide_banner -loglevel error -y -i $retroSilent -i $oldRetro -map 0:v:0 -map 1:a:0 -c:v copy -c:a copy -t 54.375 -movflags +faststart $retroFilm
if ($LASTEXITCODE -ne 0) { throw 'Could not mux Retro Glam narration' }
& ffmpeg -hide_banner -loglevel error -y -i $partyPhoto -vf 'crop=1600:900:0:65,scale=1280:720' -frames:v 1 -quality 75 (Join-Path $retroOut 'retro-glam.webp')
if ($LASTEXITCODE -ne 0) { throw 'Could not create Retro Glam poster' }
Copy-Item (Join-Path $root 'public/assets/video/production-films/v8/retro-glam-en.vtt') (Join-Path $retroOut 'retro-glam-en.vtt') -Force

# Preserve the Mom Club introduction and final scene exactly; replace only the illustrated Retro stretch and staged couple.
$originalsClips = @(
    (Segment 'originals-01-mom' $oldOriginals '0' '18.9'),
    (Segment 'originals-02-party' $retroFilm '0' '17'),
    (Segment 'originals-03-mom' $oldOriginals '35.9' '6.8')
)
$originalsSilent = JoinSegments 'originals-silent' $originalsClips
$originalsFilm = Join-Path $originalsOut 'original-experiences.mp4'
& ffmpeg -hide_banner -loglevel error -y -i $originalsSilent -i $oldOriginals -map 0:v:0 -map 1:a:0 -c:v copy -c:a copy -t 42.7 -movflags +faststart $originalsFilm
if ($LASTEXITCODE -ne 0) { throw 'Could not mux Original Experiences narration' }
Copy-Item (Join-Path $root 'public/assets/video/waterfront-launch/original-experiences-en.vtt') (Join-Path $originalsOut 'original-experiences-en.vtt') -Force
Copy-Item (Join-Path $root 'public/assets/video/waterfront-launch/original-experiences.webp') (Join-Path $originalsOut 'original-experiences.webp') -Force

# The hero preview must show both concepts and not reintroduce the old cartoon footage.
$previewClips = @(
    (Segment 'preview-01-mom' $originalsFilm '0' '5.8'),
    (Segment 'preview-02-party' $originalsFilm '18.9' '5.8')
)
$preview = JoinSegments 'experiences-preview' $previewClips
Copy-Item $preview (Join-Path $originalsOut 'experiences-preview.mp4') -Force
& ffmpeg -hide_banner -loglevel error -y -i $preview -vf 'scale=768:432' -an -c:v libx264 -preset medium -crf 26 -pix_fmt yuv420p -movflags +faststart (Join-Path $originalsOut 'experiences-preview-mobile.mp4')
if ($LASTEXITCODE -ne 0) { throw 'Could not create mobile preview' }
Copy-Item (Join-Path $root 'public/assets/video/waterfront-launch/experiences-preview.webp') (Join-Path $originalsOut 'experiences-preview.webp') -Force

Write-Output "Rendered $retroFilm"
Write-Output "Rendered $originalsFilm"
