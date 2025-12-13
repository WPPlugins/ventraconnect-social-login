<?php
namespace VentraConnect\SocialLogin\Providers;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Registry {
    public static function all(): array {
        $list = [
            'google'     => [ 'label' => __( 'Google', 'ventraconnect-social-login' ), 'pro' => false ],
            'facebook'   => [ 'label' => __( 'Facebook', 'ventraconnect-social-login' ), 'pro' => false ],
            'github'     => [ 'label' => __( 'GitHub', 'ventraconnect-social-login' ), 'pro' => false ],
            'microsoft'  => [ 'label' => __( 'Microsoft', 'ventraconnect-social-login' ), 'pro' => false ],
            'linkedin'   => [ 'label' => __( 'LinkedIn', 'ventraconnect-social-login' ), 'pro' => false ],
            'slack'      => [ 'label' => __( 'Slack', 'ventraconnect-social-login' ), 'pro' => false ],
            'discord'    => [ 'label' => __( 'Discord', 'ventraconnect-social-login' ), 'pro' => false ],
            'amazon'     => [ 'label' => __( 'Amazon', 'ventraconnect-social-login' ), 'pro' => false ],
            'yahoo'      => [ 'label' => __( 'Yahoo', 'ventraconnect-social-login' ), 'pro' => false ],
            'wordpress'  => [ 'label' => __( 'WordPress.com', 'ventraconnect-social-login' ), 'pro' => false ],
            'spotify'    => [ 'label' => __( 'Spotify', 'ventraconnect-social-login' ), 'pro' => false ],
            'line'       => [ 'label' => __( 'LINE', 'ventraconnect-social-login' ), 'pro' => false ],
            'twitter'    => [ 'label' => __( 'X', 'ventraconnect-social-login' ), 'pro' => false ],
            'twitch'     => [ 'label' => __( 'Twitch', 'ventraconnect-social-login' ), 'pro' => false ],
            'reddit'     => [ 'label' => __( 'Reddit', 'ventraconnect-social-login' ), 'pro' => false ],
            'tiktok'     => [ 'label' => __( 'TikTok', 'ventraconnect-social-login' ), 'pro' => false ],
        ];
        return $list;
    }
}
