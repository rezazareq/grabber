<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

add_action('episodes_add_form_fields','episodes_add_form_fields');
add_action('episodes_edit_form_fields','episodes_edit_form_fields');

function episodes_add_form_fields() {
    
    $id = 'poster';
    $title = __('Poster', 'tr-grabber');
    $label_set = __('Set poster', 'tr-grabber');
    $label_use = __('Use as poster', 'tr-grabber');
    $label_remove = __('Remove poster', 'tr-grabber');
    $link_title = $label_set;
    
?>

<div class="form-field term-episode-wrap">
	<label><?php _e('Search serie', 'tr-grabber'); ?></label>
    <div class="tr-grabber-suggest-content">
        <input class="trselect_search_inp" type="text" value="<?php if( isset($_GET['tr_id_post']) ){ echo get_the_title( intval($_GET['tr_id_post']) ); } ?>">
        <span class="dashicons dashicons-search"></span>
    </div>
    <div class="trsrcbx trselectcnt trselectseasons" style="display:none"></div>
    
    <div class="form-required">
        <label><?php _e('ID Serie', 'tr-grabber'); ?></label>
        <input id="serie_id_grabber" aria-required="true" name="serie_id" type="number" placeholder="<?php _e('Enter the post ID or use the search engine above', 'tr-grabber'); ?>" value="<?php if( isset( $_GET['tr_id_post'] ) ) { echo intval($_GET['tr_id_post']); } ?>">
    </div>
</div>

<div class="form-field form-required term-season-wrap">
	<label><?php _e('Season number', 'tr-grabber'); ?></label>
	<select name="season_number">
        <option value=""><?php _e('Select serie', 'tr-grabber'); ?></option>
    </select>
</div>

<div class="form-field form-required term-episode-wrap">
	<label><?php _e('Episode number', 'tr-grabber'); ?></label>
	<input aria-required="true" name="episode" type="number" value="">
</div>

<div class="form-field term-subtitle-wrap">
	<label><?php _e('Subtitle', 'tr-grabber'); ?></label>
	<input name="subtitle" type="text" value="">
</div>

<div class="form-field term-overview-wrap">
	<label><?php echo _e('Synopsis', 'tr-grabber'); ?></label>
    <?php wp_editor( '', 'content', array( 'textarea_rows' => 5, 'media_buttons' => true ) ); ?>
</div>

<div class="form-field term-date-wrap">
	<label><?php _e('Air Date', 'tr-grabber'); ?></label>
	<input name="date" type="date" value="">
</div>

<div class="form-field term-gueststars-wrap">
	<label><?php _e('Guest stars', 'tr-grabber'); ?></label>
	<input name="guest_stars" type="text" value="">
</div>

<div class="form-field term-image-wrap">
    <label><?php _e('Poster', 'tr-grabber'); ?></label>
    <div id="image"></div>
	<input class="tr-grabber-media" name="image_hotlink" type="text" value="" placeholder="<?php _e('External url', 'tr-grabber'); ?>">
	<input id="tr-grabber-media-content" name="image" type="hidden" value="">
    <button data-title="<?php echo $title; ?>" data-button="<?php echo $label_use; ?>" data-id="<?php echo $id; ?>" data-postid="0" type="button" class="button button-primary tr-grabber-media-tax"><?php _e('Upload Image', 'tr-grabber'); ?></button>
    <button style="display:none" type="button" class="button button-primary trgrabber-media-tax-delete tr-rmv"><span class="dashicons dashicons-no-alt"></span></button>
</div>

<textarea style="display:none" id="overview" name="overview"></textarea>

<input type="hidden" name="nonce" value="<?php echo wp_create_nonce( 'trgrabberlive' ); ?>">
<input type="hidden" name="type" value="2" class="tr-grabber-type">
<input type="hidden" name="grabber-type" value="episode">

<p class="submit"><button type="button" class="button button-primary tr-grabber-tax-valid-form-episode"><?php _e('Save', 'tr-grabber'); ?></button></p>

<?php
}

function episodes_edit_form_fields($tag) {
    
    $term_id = $tag->term_id;
    $episode_db = TRG_DB::get_episode_by_term($term_id);
    
    $title = __('Poster', 'tr-grabber');
    $label_use = __('Use as poster', 'tr-grabber');
    $title = __('Poster', 'tr-grabber');
    $image = get_term_meta( $term_id, 'poster_path', true ) == '' ? '' : get_term_meta( $term_id, 'still_path', true );
    $image_url = get_term_meta( $term_id, 'still_path', true ) == '' ? '' : '<img src="'.wp_get_attachment_image_src(get_term_meta( $term_id, 'still_path', true ), 'medium')[0].'" alt="'.__('image', 'tr-grabber').'">';
    $image_hotlink = get_term_meta( $term_id, 'still_path_hotlink', true ) == '' ? '' : get_term_meta( $term_id, 'still_path_hotlink', true );
    $display = $image == '' ? ' style="display:none"' : '';
    $name = $episode_db ? $episode_db->name : '';
    $content = get_term_meta($term_id, 'overview', true) == '' ? '' : get_term_meta($term_id, 'overview', true);
    $date = $episode_db ? $episode_db->air_date : '';
    $guest = get_term_meta($term_id, 'guest_stars', true) == '' ? '' : get_term_meta($term_id, 'guest_stars', true);
    $tr_id_post = $episode_db ? $episode_db->post_id : '';
?>

<tr class="form-field term-advancedbt-wrap">
    <th scope="row"></th>
    <td>
        <a target="_blank" class="button" href="<?php echo 'post.php?post='.$tr_id_post.'&amp;action=edit'; ?>"><?php _e('View Post', 'tr-grabber'); ?></a>
        <button class="grabberadvanced button" type="button"><?php _e('Advanced form', 'tr-grabber'); ?></button>
    </td>
</tr>

<tr class="form-field">  
    <th scope="row" valign="top">
        <label><?php _e('Subtitle', 'tr-grabber'); ?></label>  
    </th>  
    <td>  
        <input type="text" name="subtitle" value="<?php echo $name; ?>">
    </td>  
</tr>

<tr class="form-field">  
    <th scope="row" valign="top">
        <label><?php _e('Air Date', 'tr-grabber'); ?></label>  
    </th>  
    <td>  
        <input type="date" name="date" value="<?php echo $date; ?>">
    </td>  
</tr>

<tr class="form-field">  
    <th scope="row" valign="top">
        <label><?php _e('Guest stars', 'tr-grabber'); ?></label>  
    </th>  
    <td>  
        <input type="text" name="guest_stars" value="<?php echo $guest; ?>">
    </td>  
</tr>

<tr class="form-field term-overview-wrap">
    <th scope="row" valign="top">
        <label><?php _e('Synopsis', 'tr-grabber'); ?></label>  
    </th>
    <td>
        <?php wp_editor( $content, 'overview', array( 'textarea_rows' => 5, 'media_buttons' => true ) ); ?>
    </td>
</tr>

<tr class="form-field term-image-wrap">
    <th scope="row" valign="top">
        <label><?php _e('Poster', 'tr-grabber'); ?></label>  
    </th>
    <td>        
        <div class="term-image-wrap">
            <div id="image"><?php echo $image_url; ?></div>
            <input class="tr-grabber-media" name="image_hotlink" type="text" value="<?php echo $image_hotlink; ?>" placeholder="<?php _e('External url', 'tr-grabber'); ?>">
            <input id="tr-grabber-media-content" name="image" type="hidden" value="<?php echo $image; ?>">
            <button data-title="<?php echo $title; ?>" data-button="<?php echo $label_use; ?>" data-id="<?php echo $term_id; ?>" data-postid="0" type="button" class="button button-primary tr-grabber-media-tax"><?php _e('Upload Image', 'tr-grabber'); ?></button>
            <button<?php echo $display; ?> type="button" class="button button-primary trgrabber-media-tax-delete tr-rmv"><span class="dashicons dashicons-no-alt"></span></button>
        </div>
    </td>
</tr>

<?php
}

function save_episodes_custom_meta( $term_id ) {

	if ( isset( $_POST['image_hotlink'] ) ) {
        
        $new_hotlink_value = ( isset( $_POST['image_hotlink'] ) ? ( $_POST['image_hotlink'] ) : '' );
        $meta_hotlink = get_term_meta( $term_id, 'poster_path_hotlink', true ) == '' ? '' : get_term_meta( $term_id, 'poster_path_hotlink', true );
        
        if ( $new_hotlink_value && '' == $meta_hotlink ){
            add_term_meta( $term_id, 'poster_path_hotlink', $new_hotlink_value, true );
        }
        elseif ( $new_hotlink_value && $new_hotlink_value != $meta_hotlink ){
            update_term_meta( $term_id, 'poster_path_hotlink', $new_hotlink_value );
        }
        elseif ( '' == $new_hotlink_value && $meta_hotlink ){
            delete_term_meta( $term_id, 'poster_path_hotlink', $meta_hotlink );
        }
        
	}
    
	if ( isset( $_POST['image'] ) ) {
        
        $new_image_value = ( isset( $_POST['image'] ) ? ( $_POST['image'] ) : '' );
        $meta_image = get_term_meta( $term_id, 'poster_path', true ) == '' ? '' : get_term_meta( $term_id, 'poster_path', true );
        
        if ( $new_image_value && '' == $meta_image ){
            add_term_meta( $term_id, 'poster_path', $new_image_value, true );
        }
        elseif ( $new_image_value && $new_image_value != $meta_image ){
            update_term_meta( $term_id, 'poster_path', $new_image_value );
        }
        if ( '' == $new_image_value && $meta_image ){
            delete_term_meta( $term_id, 'poster_path', $meta_image );
        }
        
	}
    
    $post_id = isset( $_POST['serie_id'] ) ? absint( $_POST['serie_id'] ) : 0;
    $season_number = isset( $_POST['season_number'] ) ? absint( $_POST['season_number'] ) : 0;
    $episode_number = isset( $_POST['episode'] ) ? absint( $_POST['episode'] ) : 0;
    $subtitle = isset( $_POST['subtitle'] ) ? sanitize_text_field( $_POST['subtitle'] ) : null;
    $air_date = isset( $_POST['date'] ) ? sanitize_text_field( $_POST['date'] ) : null;
    
    if ( $post_id ) {
        TRG_DB::upsert_episode([
            'post_id' => $post_id,
            'term_id' => $term_id,
            'season_number' => $season_number,
            'episode_number' => $episode_number,
            'is_special' => ($season_number === 0) ? 1 : 0,
            'name' => $subtitle,
            'air_date' => $air_date,
        ]);
    }
    
	if ( isset( $_POST['overview'] ) ) {
        
        $new_overview_value = ( isset( $_POST['overview'] ) ? ( $_POST['overview'] ) : '' );
        $meta_overview = get_term_meta( $term_id, 'overview', true ) == '' ? '' : get_term_meta( $term_id, 'overview', true );
        
        if ( $new_overview_value && '' == $meta_overview ){
            add_term_meta( $term_id, 'overview', $new_overview_value, true );
        }
        elseif ( $new_overview_value && $new_overview_value != $meta_overview ){
            update_term_meta( $term_id, 'overview', $new_overview_value );
        }
        elseif ( '' == $new_overview_value && $meta_overview ){
            delete_term_meta( $term_id, 'overview', $meta_overview );
        }
        
	}
    
	if ( isset( $_POST['guest_stars'] ) ) {
        
        $new_guest_value = ( isset( $_POST['guest_stars'] ) ? ( $_POST['guest_stars'] ) : '' );
        $meta_guest = get_term_meta( $term_id, 'guest_stars', true ) == '' ? '' : get_term_meta( $term_id, 'guest_stars', true );
        
        if ( $new_guest_value && '' == $meta_guest ){
            add_term_meta( $term_id, 'guest_stars', $new_guest_value, true );
        }
        elseif ( $new_guest_value && $new_guest_value != $meta_guest ){
            update_term_meta( $term_id, 'guest_stars', $new_guest_value );
        }
        elseif ( '' == $new_guest_value && $meta_guest ){
            delete_term_meta( $term_id, 'guest_stars', $meta_guest );
        }
        
	}
    
    $slug_episodes = TR_GRABBER_SLUG_EPISODES;
    $name_episodes = TR_GRABBER_TITLE_EPISODES;
    $subtitle_episodes = TR_GRABBER_SUBTITLE_EPISODES;
    
    $vars = array( '{name}', '{season}', '{episode}' );
    $vars_replace = array( get_the_title( $post_id ), $season_number, $episode_number );
        
    $slug_episodes = str_replace( $vars, $vars_replace, $slug_episodes );
    $name_episodes = str_replace( $vars, $vars_replace, $name_episodes );
    $subtitle_episodes = str_replace( $vars, $vars_replace, $subtitle_episodes );
    
    wp_update_term( $term_id, 'episodes', array(
      'name' => $name_episodes,
      'slug' => $slug_episodes
    ));
    
    if ( $post_id ) {
        wp_set_object_terms($post_id, $term_id, 'episodes', true);
        update_post_meta( $post_id, TR_GRABBER_FIELD_NEPISODES, TRG_DB::count_episodes( $post_id ) );
        
        $term_id_season = TRG_DB::get_seasons($post_id, $season_number);
        if ( !empty($term_id_season[0]->term_id) ) {
            update_term_meta( $term_id_season[0]->term_id, 'number_of_episodes', TRG_DB::count_episodes( $post_id, $season_number ) );
        }
    }
}

add_action( 'create_episodes', 'save_episodes_custom_meta', 10, 2 );

function save_episodesedit_custom_meta( $term_id ) {
    
	if ( isset( $_POST['image_hotlink'] ) ) {
        
        $new_hotlink_value = ( isset( $_POST['image_hotlink'] ) ? ( $_POST['image_hotlink'] ) : '' );
        $meta_hotlink = get_term_meta( $term_id, 'still_path_hotlink', true ) == '' ? '' : get_term_meta( $term_id, 'still_path_hotlink', true );
        
        if ( $new_hotlink_value && '' == $meta_hotlink ){
            add_term_meta( $term_id, 'still_path_hotlink', $new_hotlink_value, true );
        }
        elseif ( $new_hotlink_value && $new_hotlink_value != $meta_hotlink ){
            update_term_meta( $term_id, 'still_path_hotlink', $new_hotlink_value );
        }
        elseif ( '' == $new_hotlink_value && $meta_hotlink ){
            delete_term_meta( $term_id, 'still_path_hotlink', $meta_hotlink );
        }
        
	}
    
	if ( isset( $_POST['image'] ) ) {
        
        $new_image_value = ( isset( $_POST['image'] ) ? ( $_POST['image'] ) : '' );
        $meta_image = get_term_meta( $term_id, 'still_path', true ) == '' ? '' : get_term_meta( $term_id, 'still_path', true );
        
        if ( $new_image_value && '' == $meta_image ){
            add_term_meta( $term_id, 'still_path', $new_image_value, true );
        }
        elseif ( $new_image_value && $new_image_value != $meta_image ){
            update_term_meta( $term_id, 'still_path', $new_image_value );
        }
        elseif ( '' == $new_image_value && $meta_image ){
            delete_term_meta( $term_id, 'still_path', $meta_image );
        }
        
	}
    
    
    if ( isset( $_POST['overview'] ) ) {
        
        $new_overview_value = ( isset( $_POST['overview'] ) ? ( $_POST['overview'] ) : '' );
        $meta_overview = get_term_meta( $term_id, 'overview', true ) == '' ? '' : get_term_meta( $term_id, 'overview', true );
        
        if ( $new_overview_value && '' == $meta_overview ){
            add_term_meta( $term_id, 'overview', $new_overview_value, true );
        }
        elseif ( $new_overview_value && $new_overview_value != $meta_overview ){
            update_term_meta( $term_id, 'overview', $new_overview_value );
        }
        elseif ( '' == $new_overview_value && $meta_overview ){
            delete_term_meta( $term_id, 'overview', $meta_overview );
        }
        
    }
    
    $episode_db = TRG_DB::get_episode_by_term($term_id);
    if ( $episode_db ) {
        global $wpdb;
        $table = $wpdb->prefix . 'trg_episodes';
        $update_data = [];
        $update_formats = [];
        
        if ( isset( $_POST['date'] ) ) {
            $update_data['air_date'] = sanitize_text_field( $_POST['date'] );
            $update_formats[] = '%s';
        }
        if ( isset( $_POST['subtitle'] ) ) {
            $update_data['name'] = sanitize_text_field( $_POST['subtitle'] );
            $update_formats[] = '%s';
        }
        
        if ( !empty( $update_data ) ) {
            $wpdb->update( $table, $update_data, [ 'term_id' => $term_id ], $update_formats, [ '%d' ] );
        }
    }
    
	if ( isset( $_POST['guest_stars'] ) ) {
        
        $new_guest_value = ( isset( $_POST['guest_stars'] ) ? ( $_POST['guest_stars'] ) : '' );
        $meta_guest = get_term_meta( $term_id, 'guest_stars', true ) == '' ? '' : get_term_meta( $term_id, 'guest_stars', true );
        
        if ( $new_guest_value && '' == $meta_guest ){
            add_term_meta( $term_id, 'guest_stars', $new_guest_value, true );
        }
        elseif ( $new_guest_value && $new_guest_value != $meta_guest ){
            update_term_meta( $term_id, 'guest_stars', $new_guest_value );
        }
        elseif ( '' == $new_guest_value && $meta_guest ){
            delete_term_meta( $term_id, 'guest_stars', $meta_guest );
        }
        
	}

}

add_action( 'edited_episodes', 'save_episodesedit_custom_meta', 10, 2 );

function delete_episodes_grabber( $term_id, $taxonomy ) {
        
    if( $taxonomy == 'episodes' ) {
        $episode_db = TRG_DB::get_episode_by_term($term_id);
        if ( $episode_db ) {
            TRG_DB::delete_episode_by_term($term_id);
            TRG_DB::delete_links($term_id, 'episode');
            
            update_post_meta( $episode_db->post_id, TR_GRABBER_FIELD_NEPISODES, TRG_DB::count_episodes( $episode_db->post_id ) );
            
            $term_id_season = TRG_DB::get_seasons($episode_db->post_id, $episode_db->season_number);
            if( !empty( $term_id_season[0]->term_id ) ) {
                update_term_meta( $term_id_season[0]->term_id, 'number_of_episodes', TRG_DB::count_episodes( $episode_db->post_id, $episode_db->season_number ) );
            }
        }
    }

}

add_action( 'pre_delete_term', 'delete_episodes_grabber', 10, 2 );