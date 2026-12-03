<?php


namespace Composer\Autoload;

class ComposerStaticInitda91191bc4758cd4a9cc4f6114e53bb5
{
    public static $classMap = array (
        'BPML\\Request\\Ajax' => __DIR__ . '/../..' . '/includes/Request/Ajax.php',
        'BPML_Compatibility' => __DIR__ . '/../..' . '/includes/class-bpml-compatibility.php',
        'BPML_Filters' => __DIR__ . '/../..' . '/includes/class.filters.php',
        'BPML_XProfile' => __DIR__ . '/../..' . '/includes/class.xprofile.php',
        'Composer\\InstalledVersions' => __DIR__ . '/..' . '/composer/InstalledVersions.php',
        'WPML\\BuddyPress\\Activities' => __DIR__ . '/../..' . '/includes/class.activities.php',
        'WPML\\BuddyPress\\ActivityTopics' => __DIR__ . '/../..' . '/includes/class.activityTopics.php',
        'WPML\\BuddyPress\\Addons\\BPXprofileCustomFieldTypes' => __DIR__ . '/../..' . '/includes/addons/BPXprofileCustomFieldTypes.php',
        'WPML\\BuddyPress\\Albums' => __DIR__ . '/../..' . '/includes/class.albums.php',
        'WPML\\BuddyPress\\DirectoryPostTypeNotice' => __DIR__ . '/../..' . '/includes/class.directoryPostTypeNotice.php',
        'WPML\\BuddyPress\\Documents' => __DIR__ . '/../..' . '/includes/class.documents.php',
        'WPML\\BuddyPress\\Emails' => __DIR__ . '/../..' . '/includes/class.emails.php',
        'WPML\\BuddyPress\\ForumActivities' => __DIR__ . '/../..' . '/includes/class.forumActivities.php',
        'WPML\\BuddyPress\\ForumCounts' => __DIR__ . '/../..' . '/includes/class.forumCounts.php',
        'WPML\\BuddyPress\\GroupTypes' => __DIR__ . '/../..' . '/includes/class.groupTypes.php',
        'WPML\\BuddyPress\\Groups' => __DIR__ . '/../..' . '/includes/class.groups.php',
        'WPML\\BuddyPress\\Members' => __DIR__ . '/../..' . '/includes/class.members.php',
        'WPML\\BuddyPress\\ProfileTypes' => __DIR__ . '/../..' . '/includes/class.profileTypes.php',
        'WPML\\BuddyPress\\Sanitizer' => __DIR__ . '/../..' . '/includes/class.sanitizer.php',
        'WPML\\BuddyPress\\StringSourceLanguage' => __DIR__ . '/../..' . '/includes/class.string-source-language.php',
        'WPML\\BuddyPress\\StringTranslationPolicy' => __DIR__ . '/../..' . '/includes/class.string-translation-policy.php',
        'WPML\\BuddyPress\\StringTranslationWrite' => __DIR__ . '/../..' . '/includes/class.string-translation-write.php',
        'WPML\\BuddyPress\\Upgrade' => __DIR__ . '/../..' . '/includes/class.upgrade.php',
        'WPML_Core_Version_Check' => __DIR__ . '/..' . '/wpml-shared/wpml-lib-dependencies/src/dependencies/class-wpml-core-version-check.php',
        'WPML_Dependencies' => __DIR__ . '/..' . '/wpml-shared/wpml-lib-dependencies/src/dependencies/class-wpml-dependencies.php',
        'WPML_Dependencies_Default_Texts' => __DIR__ . '/..' . '/wpml-shared/wpml-lib-dependencies/src/dependencies/class-wpml-dependencies-default-texts.php',
        'WPML_Dependencies_Texts' => __DIR__ . '/..' . '/wpml-shared/wpml-lib-dependencies/src/dependencies/interface-wpml-dependencies-texts.php',
        'WPML_PHP_Version_Check' => __DIR__ . '/..' . '/wpml-shared/wpml-lib-dependencies/src/dependencies/class-wpml-php-version-check.php',
    );

    public static function getInitializer(ClassLoader $loader)
    {
        return \Closure::bind(function () use ($loader) {
            $loader->classMap = ComposerStaticInitda91191bc4758cd4a9cc4f6114e53bb5::$classMap;

        }, null, ClassLoader::class);
    }
}
