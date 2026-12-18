<?php
/**
 * VK Swiper Config
 *
 * @package Lightning G3
 */

use VektorInc\VK_Swiper\VkSwiper;
// Register this copy before the registry resolves candidates at init priority 20.
// init 優先度20で候補が確定する前に、このコピーを登録する.
require_once dirname( __DIR__, 3 ) . '/vendor/vektor-inc/vk-swiper/bootstrap.php';

new VkSwiper();
VkSwiper::enqueue_swiper();
