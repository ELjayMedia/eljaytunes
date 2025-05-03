use FFMpeg\FFMpeg;

$ffmpeg = FFMpeg::create([
    'ffmpeg.binaries'  => env('FFMPEG_PATH', 'ffmpeg'),
    'ffprobe.binaries' => env('FFPROBE_PATH', 'ffprobe'),
    // Add any additional configuration here
]);

// Example usage
$video = $ffmpeg->open('path/to/video.mp4');
// Perform transcoding or other operations...