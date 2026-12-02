<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_store
 */

/**
 * Curated content for the App Store: hand-written entries kept as content objects of the site (an extension directory
 * such as exponential.earth's /extensions), found by their package name and shown on the app's page and on Discover
 * above or beside the data of the sources (Packagist, GitHub).
 *
 * appstore.ini [Curated]: Enabled, RootNodeID (or RootRemoteID), ClassIdentifier, Attributes[<role>]=<attribute
 * identifier> for the roles package, brief, intro, version, status, compatible, url, image, icon, screenshots. The
 * entries are read with the visibility ignored, so the directory can be hidden once the store shows it; the parent
 * folder of an entry is its directory category. An entry without a valid package name is "not yet packaged".
 */
class expAppStoreCurated
{
    /** @var array|null the entries of this request, by package name (unpackaged ones under '#<node id>') */
    private static $entries = null;

    public static function enabled()
    {
        return expAppStore::setting( 'Curated', 'Enabled', 'disabled' ) === 'enabled';
    }

    /** @return eZContentObjectTreeNode|null the root of the curated entries */
    public static function root()
    {
        if ( !self::enabled() )
            return null;
        $remoteID = (string) expAppStore::setting( 'Curated', 'RootRemoteID', '' );
        if ( $remoteID !== '' )
        {
            $object = eZContentObject::fetchByRemoteID( $remoteID );
            return $object ? $object->attribute( 'main_node' ) : null;
        }
        $nodeID = (int) expAppStore::setting( 'Curated', 'RootNodeID', 0 );
        return $nodeID ? eZContentObjectTreeNode::fetch( $nodeID ) : null;
    }

    /** @return array role => attribute identifier */
    private static function roles()
    {
        $defaults = array( 'package' => 'composer', 'brief' => 'brief', 'intro' => 'intro', 'version' => 'version', 'status' => 'status',
                           'compatible' => 'compatible_with', 'url' => 'external_url', 'image' => 'screenshot', 'icon' => 'icon',
                           'screenshots' => 'screenshots' );
        return array_merge( $defaults, array_filter( (array) expAppStore::setting( 'Curated', 'Attributes', array() ) ) );
    }

    /** @return array every curated entry, by package name (unpackaged ones by '#<node id>'), in the directory's order */
    public static function all()
    {
        if ( self::$entries !== null )
            return self::$entries;
        self::$entries = array();
        $root = self::root();
        if ( !$root )
            return self::$entries;
        $nodes = $root->subTree( array( 'ClassFilterType' => 'include',
                                        'ClassFilterArray' => array( (string) expAppStore::setting( 'Curated', 'ClassIdentifier', 'project' ) ),
                                        'IgnoreVisibility' => true, 'Limitation' => array(), 'SortBy' => array( 'path', true ) ) );
        foreach ( (array) $nodes as $node )
        {
            $entry = self::entry( $node );
            self::$entries[$entry['packaged'] ? $entry['package'] : '#' . $entry['node_id']] = $entry;
        }
        return self::$entries;
    }

    /** @return array|null the curated entry of a package */
    public static function forPackage( $name )
    {
        $all = self::all();
        $name = strtolower( trim( (string) $name ) );
        return isset( $all[$name] ) ? $all[$name] : null;
    }

    /** @return array the curated entries grouped by their directory category (the parent folder), in order */
    public static function byCategory()
    {
        $groups = array();
        foreach ( self::all() as $entry )
        {
            $key = $entry['category_id'];
            if ( !isset( $groups[$key] ) )
                $groups[$key] = array( 'id' => $key, 'label' => $entry['category'], 'entries' => array() );
            $groups[$key]['entries'][] = $entry;
        }
        return array_values( $groups );
    }

    /** One entry: its texts as strings, the rich text as the attribute (for attribute_view_gui), images, links. */
    private static function entry( eZContentObjectTreeNode $node )
    {
        $roles = self::roles();
        $map = $node->attribute( 'object' )->dataMap();
        $get = function ( $role ) use ( $roles, $map )
        {
            return isset( $roles[$role], $map[$roles[$role]] ) ? $map[$roles[$role]] : null;
        };
        $text = function ( $role ) use ( $get )
        {
            $a = $get( $role );
            return $a ? trim( (string) $a->toString() ) : '';
        };
        $package = strtolower( $text( 'package' ) );
        $parent = $node->attribute( 'parent' );
        $intro = $get( 'intro' );
        $images = array();
        foreach ( array( 'image', 'icon', 'screenshots' ) as $role )
            foreach ( self::imagesOf( $get( $role ) ) as $url )
                $images[$role][] = $url;
        return array(
            'node_id' => (int) $node->attribute( 'node_id' ),
            'name' => (string) $node->attribute( 'name' ),
            'package' => $package,
            'packaged' => expAppStore::isPackageName( $package ),
            'category' => $parent ? (string) $parent->attribute( 'name' ) : '',
            'category_id' => $parent ? (int) $parent->attribute( 'node_id' ) : 0,
            'brief' => $text( 'brief' ),
            'intro' => $intro && $intro->hasContent() ? $intro : null,
            'version' => $text( 'version' ),
            'status' => $text( 'status' ),
            'compatible' => $text( 'compatible' ),
            'url' => $text( 'url' ),
            'icon' => isset( $images['icon'][0] ) ? $images['icon'][0] : ( isset( $images['image'][0] ) ? $images['image'][0] : '' ),
            'screenshots' => array_values( array_unique( array_merge( isset( $images['image'] ) ? $images['image'] : array(),
                                                                      isset( $images['screenshots'] ) ? $images['screenshots'] : array() ) ) ),
            'modified' => (int) $node->attribute( 'object' )->attribute( 'modified' ),
        );
    }

    /** @return string[] the URLs of the images of an image attribute or of the image objects a relation points to */
    private static function imagesOf( $attribute )
    {
        if ( !$attribute || !$attribute->hasContent() )
            return array();
        $type = $attribute->attribute( 'data_type_string' );
        if ( $type === 'ezimage' )
        {
            $original = $attribute->content()->attribute( 'original' );
            return !empty( $original['url'] ) ? array( '/' . ltrim( $original['url'], '/' ) ) : array();
        }
        $ids = array();
        if ( $type === 'ezobjectrelation' )
            $ids[] = (int) $attribute->attribute( 'data_int' );
        elseif ( $type === 'ezobjectrelationlist' )
        {
            $content = $attribute->content();
            foreach ( (array) $content['relation_list'] as $relation )
                $ids[] = (int) $relation['contentobject_id'];
        }
        $urls = array();
        foreach ( array_filter( $ids ) as $id )
        {
            $object = eZContentObject::fetch( $id );
            if ( !$object )
                continue;
            foreach ( $object->dataMap() as $a )
                if ( $a->attribute( 'data_type_string' ) === 'ezimage' && $a->hasContent() )
                {
                    $original = $a->content()->attribute( 'original' );
                    if ( !empty( $original['url'] ) )
                        $urls[] = '/' . ltrim( $original['url'], '/' );
                    break;
                }
        }
        return $urls;
    }
}
