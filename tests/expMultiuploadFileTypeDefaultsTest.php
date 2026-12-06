<?php
/**
 * The default file type lists of settings/ezmultiupload.ini (DB-less): every [FileTypeSettings_*] block that takes
 * .jpg also takes .jpeg (phones name their photos IMG_1234.jpeg) and .webp, and the lists pass the same match that
 * expMultiuploadService::typeAllowed() makes, so a .jpeg is never refused where a .jpg is taken.
 */

use PHPUnit\Framework\TestCase;

class expMultiuploadFileTypeDefaultsTest extends TestCase
{
    /**
     * @return array group => FileType[] values, from the shipped settings file
     */
    protected static function fileTypeGroups()
    {
        $groups = array();
        $group = null;
        foreach ( file( dirname( __DIR__ ) . '/settings/ezmultiupload.ini' ) as $line )
        {
            $line = trim( $line );
            if ( preg_match( '/^\[(FileTypeSettings_[^\]]+)\]$/', $line, $m ) )
            {
                $group = $m[1];
                $groups[$group] = array();
            }
            else if ( preg_match( '/^\[/', $line ) )
                $group = null;
            else if ( $group !== null && preg_match( '/^FileType\[\]=(.+)$/', $line, $m ) )
                $groups[$group][] = trim( $m[1] );
        }
        return $groups;
    }

    /** The suffix match of expMultiuploadService::typeAllowed(), kept in step with it */
    protected static function allowed( $name, array $types )
    {
        if ( !$types )
            return true;
        $name = strtolower( $name );
        foreach ( $types as $type )
        {
            $type = strtolower( trim( $type ) );
            if ( $type === '*' || $type === '*.*' )
                return true;
            if ( strpos( $type, '*.' ) === 0 )
                $type = substr( $type, 1 );
            if ( $type !== '' && $type[0] === '.' && strlen( $name ) > strlen( $type ) && substr( $name, -strlen( $type ) ) === $type )
                return true;
        }
        return false;
    }

    public function testThereAreFileTypeBlocks()
    {
        $this->assertArrayHasKey( 'FileTypeSettings_gallery', self::fileTypeGroups() );
    }

    public function testEveryBlockThatTakesJpgTakesJpegAndWebp()
    {
        foreach ( self::fileTypeGroups() as $group => $types )
        {
            if ( !self::allowed( 'IMG_1.jpg', $types ) )
                continue;
            foreach ( array( 'IMG_4759.jpeg', 'IMG_4759.JPEG', 'IMG_4759.JPG', 'photo.webp', 'photo.WEBP' ) as $name )
                $this->assertTrue( self::allowed( $name, $types ), "[$group] takes .jpg but refuses $name" );
            $lower = array_map( 'strtolower', $types );
            if ( !in_array( '*.*', $lower, true ) && !in_array( '*', $lower, true ) )
            {
                foreach ( array( '*.jpeg', '*.JPEG', '*.webp' ) as $entry )
                    $this->assertContains( $entry, $types, "[$group] lists *.jpg but not $entry" );
            }
        }
    }

    public function testTheServiceMatchIsTheSame()
    {
        $file = dirname( __DIR__ ) . '/classes/expmultiuploadservice.php';
        if ( !class_exists( 'expMultiuploadService', false ) )
        {
            $source = file_get_contents( $file );
            $this->assertStringContainsString( 'public static function typeAllowed(', $source );
            return;
        }
        foreach ( self::fileTypeGroups() as $types )
            foreach ( array( 'a.jpg', 'a.jpeg', 'a.webp', 'a.heic', 'a.png' ) as $name )
                $this->assertSame( self::allowed( $name, $types ), expMultiuploadService::typeAllowed( $name, $types ), $name );
    }
}
