<?php
/**
 * Create Fixtures Admin View
 *
 * @var array $results Results from form processing
 * @var array $regions Available regions
 * @var array $clubs Available clubs/associations
 * @var array $leagues Available leagues
 * @var array $seasons Available seasons
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
?>

<div class="wrap sportspress sportspress-bulk-create-fixtures-wrap">
	<h1><?php esc_html_e( 'Create Fixtures', 'sportspress' ); ?></h1>

	<?php if ( ! empty( $results['summary'] ) ) : ?>
		<div class="notice notice-success is-dismissible">
			<p><?php echo esc_html( $results['summary'] ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $results['errors'] ) ) : ?>
		<div class="notice notice-error">
			<ul>
				<?php foreach ( $results['errors'] as $error ) : ?>
					<li><?php echo esc_html( $error ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $results['success'] ) && count( $results['success'] ) <= 10 ) : ?>
		<div class="notice notice-info">
			<ul>
				<?php foreach ( $results['success'] as $success ) : ?>
					<li><?php echo esc_html( $success ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<div class="sp-bulk-create-fixtures-form" style="max-width: 800px; margin-top: 20px;">
		<form method="post" action="">
			<?php wp_nonce_field( 'sp_bulk_create_fixtures_action', 'sp_bulk_create_fixtures' ); ?>

			<table class="form-table">
				<tbody>
					<tr>
						<th scope="row">
							<label for="sp_team_filter_type"><?php esc_html_e( 'Filter Teams By', 'sportspress' ); ?></label>
						</th>
						<td>
							<select name="sp_team_filter_type" id="sp_team_filter_type" class="regular-text" style="width: 300px;">
								<option value=""><?php esc_html_e( '&mdash; No Filter &mdash;', 'sportspress' ); ?></option>
								<option value="region" <?php selected( isset( $_POST['sp_team_filter_type'] ) ? sanitize_text_field( wp_unslash( $_POST['sp_team_filter_type'] ) ) : '', 'region' ); ?>><?php esc_html_e( 'Region', 'sportspress' ); ?></option>
								<option value="club" <?php selected( isset( $_POST['sp_team_filter_type'] ) ? sanitize_text_field( wp_unslash( $_POST['sp_team_filter_type'] ) ) : '', 'club' ); ?>><?php esc_html_e( 'Club / Association', 'sportspress' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Filter teams by Region or Club/Association to make fixture entry easier.', 'sportspress' ); ?></p>
						</td>
					</tr>
					<tr id="sp_team_filter_region_wrapper" style="<?php echo ( isset( $_POST['sp_team_filter_type'] ) && 'region' === sanitize_text_field( wp_unslash( $_POST['sp_team_filter_type'] ) ) ) ? '' : 'display: none;'; ?>">
						<th scope="row">
							<label for="sp_team_filter_region"><?php esc_html_e( 'Region', 'sportspress' ); ?></label>
						</th>
						<td>
							<?php if ( ! empty( $regions ) ) : ?>
								<select name="sp_team_filter_region" id="sp_team_filter_region" class="regular-text" style="width: 300px;">
									<option value=""><?php esc_html_e( '&mdash; Select Region &mdash;', 'sportspress' ); ?></option>
									<?php foreach ( $regions as $region_id => $region_name ) : ?>
										<option value="<?php echo esc_attr( $region_id ); ?>" <?php selected( isset( $_POST['sp_team_filter_region'] ) ? absint( $_POST['sp_team_filter_region'] ) : 0, $region_id ); ?>>
											<?php echo esc_html( $region_name ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							<?php else : ?>
								<p class="description" style="color: #d63638;">
									<?php esc_html_e( 'No regions found.', 'sportspress' ); ?>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr id="sp_team_filter_club_wrapper" style="<?php echo ( isset( $_POST['sp_team_filter_type'] ) && 'club' === sanitize_text_field( wp_unslash( $_POST['sp_team_filter_type'] ) ) ) ? '' : 'display: none;'; ?>">
						<th scope="row">
							<label for="sp_team_filter_club"><?php esc_html_e( 'Club / Association', 'sportspress' ); ?></label>
						</th>
						<td>
							<?php if ( ! empty( $clubs ) ) : ?>
								<select name="sp_team_filter_club" id="sp_team_filter_club" class="regular-text" style="width: 300px;">
									<option value=""><?php esc_html_e( '&mdash; Select Club / Association &mdash;', 'sportspress' ); ?></option>
									<?php foreach ( $clubs as $club_id => $club_data ) : ?>
										<option 
											value="<?php echo esc_attr( $club_id ); ?>" 
											data-league-id="<?php echo esc_attr( $club_data['league_id'] ); ?>"
											<?php selected( isset( $_POST['sp_team_filter_club'] ) ? absint( $_POST['sp_team_filter_club'] ) : 0, $club_id ); ?>>
											<?php echo esc_html( $club_data['name'] ); ?> (<?php echo esc_html( $club_data['type'] ); ?>)
										</option>
									<?php endforeach; ?>
								</select>
							<?php else : ?>
								<p class="description" style="color: #d63638;">
									<?php esc_html_e( 'No clubs or associations found.', 'sportspress' ); ?>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="sp_league"><?php esc_html_e( 'League', 'sportspress' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<?php if ( ! empty( $leagues ) ) : ?>
								<select name="sp_league" id="sp_league" class="regular-text" required style="width: 300px;">
									<option value=""><?php esc_html_e( '&mdash; Select League &mdash;', 'sportspress' ); ?></option>
									<?php foreach ( $leagues as $league_term_id => $league_data ) : ?>
										<option 
											value="<?php echo esc_attr( $league_term_id ); ?>" 
											data-region-id="<?php echo esc_attr( $league_data['region_id'] ); ?>"
											data-is-national="<?php echo esc_attr( $league_data['is_national'] ); ?>"
											data-owner-id="<?php echo esc_attr( $league_data['owner_id'] ); ?>"
											<?php selected( isset( $_POST['sp_league'] ) ? absint( $_POST['sp_league'] ) : 0, $league_term_id ); ?>>
											<?php echo esc_html( $league_data['name'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Leagues are filtered by the selected Region or Club/Association.', 'sportspress' ); ?></p>
							<?php else : ?>
								<p class="description" style="color: #d63638;">
									<?php esc_html_e( 'No leagues found. Please create a league first.', 'sportspress' ); ?>
									<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=sp_league' ) ); ?>"><?php esc_html_e( 'Add League', 'sportspress' ); ?></a>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="sp_season"><?php esc_html_e( 'Season', 'sportspress' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<?php if ( ! empty( $seasons ) ) : ?>
								<select name="sp_season" id="sp_season" class="regular-text" required style="width: 300px;">
									<option value=""><?php esc_html_e( '&mdash; Select Season &mdash;', 'sportspress' ); ?></option>
									<?php foreach ( $seasons as $season_term_id => $season_name ) : ?>
										<option value="<?php echo esc_attr( $season_term_id ); ?>" <?php selected( isset( $_POST['sp_season'] ) ? absint( $_POST['sp_season'] ) : 0, $season_term_id ); ?>>
											<?php echo esc_html( $season_name ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							<?php else : ?>
								<p class="description" style="color: #d63638;">
									<?php esc_html_e( 'No seasons found. Please create a season first.', 'sportspress' ); ?>
									<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=sp_season' ) ); ?>"><?php esc_html_e( 'Add Season', 'sportspress' ); ?></a>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="sp_round"><?php esc_html_e( 'Round / Week', 'sportspress' ); ?></label>
						</th>
						<td>
							<input 
								name="sp_round" 
								id="sp_round" 
								type="text" 
								class="regular-text" 
								value="<?php echo isset( $_POST['sp_round'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['sp_round'] ) ) ) : ''; ?>"
								placeholder="<?php esc_attr_e( 'e.g., Round 1, Week 1', 'sportspress' ); ?>"
							>
							<p class="description"><?php esc_html_e( 'Optional: Enter the round or week number for these fixtures.', 'sportspress' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="sp_date"><?php esc_html_e( 'Date', 'sportspress' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<input 
								name="sp_date" 
								id="sp_date" 
								type="date" 
								class="regular-text" 
								required
								value="<?php echo isset( $_POST['sp_date'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['sp_date'] ) ) ) : ''; ?>"
							>
							<p class="description"><?php esc_html_e( 'Date for all fixtures.', 'sportspress' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label><?php esc_html_e( 'Fixture Pairs', 'sportspress' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<!-- Hidden template for cloning new fixture pairs -->
							<div id="sp_fixture_pair_template" style="display: none;">
								<div class="sp-fixture-pair" data-pair-index="template">
									<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px; flex-wrap: wrap;">
										<select name="sp_fixture_team_1[]" class="sp-team-select-1 regular-text" style="flex: 1; min-width: 200px;" disabled>
											<option value=""><?php esc_html_e( '&mdash; Select Team &mdash;', 'sportspress' ); ?></option>
											<?php foreach ( $teams as $team_id => $team_data ) : ?>
												<option 
													value="<?php echo esc_attr( $team_id ); ?>" 
													data-region-id="<?php echo esc_attr( $team_data['region_id'] ); ?>"
													data-club-id="<?php echo esc_attr( $team_data['club_id'] ); ?>">
													<?php echo esc_html( $team_data['name'] ); ?>
												</option>
											<?php endforeach; ?>
										</select>
										<span style="font-weight: bold;"><?php esc_html_e( 'vs', 'sportspress' ); ?></span>
										<select name="sp_fixture_team_2[]" class="sp-team-select-2 regular-text" style="flex: 1; min-width: 200px;" disabled>
											<option value=""><?php esc_html_e( '&mdash; Select Team &mdash;', 'sportspress' ); ?></option>
											<?php foreach ( $teams as $team_id => $team_data ) : ?>
												<option 
													value="<?php echo esc_attr( $team_id ); ?>" 
													data-region-id="<?php echo esc_attr( $team_data['region_id'] ); ?>"
													data-club-id="<?php echo esc_attr( $team_data['club_id'] ); ?>">
													<?php echo esc_html( $team_data['name'] ); ?>
												</option>
											<?php endforeach; ?>
										</select>
										<input 
											type="time" 
											name="sp_fixture_time[]" 
											class="sp-fixture-time regular-text" 
											style="width: 120px;"
											value=""
										>
										<button type="button" class="button sp-remove-fixture-pair"><?php esc_html_e( 'Remove', 'sportspress' ); ?></button>
									</div>
								</div>
							</div>
							<div id="sp_fixture_pairs_container">
								<div class="sp-fixture-pair" data-pair-index="0">
									<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px; flex-wrap: wrap;">
										<select name="sp_fixture_team_1[]" class="sp-team-select-1 regular-text" style="flex: 1; min-width: 200px;" disabled>
											<option value=""><?php esc_html_e( '&mdash; Select Team &mdash;', 'sportspress' ); ?></option>
											<?php foreach ( $teams as $team_id => $team_data ) : ?>
												<option 
													value="<?php echo esc_attr( $team_id ); ?>" 
													data-region-id="<?php echo esc_attr( $team_data['region_id'] ); ?>"
													data-club-id="<?php echo esc_attr( $team_data['club_id'] ); ?>">
													<?php echo esc_html( $team_data['name'] ); ?>
												</option>
											<?php endforeach; ?>
										</select>
										<span style="font-weight: bold;"><?php esc_html_e( 'vs', 'sportspress' ); ?></span>
										<select name="sp_fixture_team_2[]" class="sp-team-select-2 regular-text" style="flex: 1; min-width: 200px;" disabled>
											<option value=""><?php esc_html_e( '&mdash; Select Team &mdash;', 'sportspress' ); ?></option>
											<?php foreach ( $teams as $team_id => $team_data ) : ?>
												<option 
													value="<?php echo esc_attr( $team_id ); ?>" 
													data-region-id="<?php echo esc_attr( $team_data['region_id'] ); ?>"
													data-club-id="<?php echo esc_attr( $team_data['club_id'] ); ?>">
													<?php echo esc_html( $team_data['name'] ); ?>
												</option>
											<?php endforeach; ?>
										</select>
										<input 
											type="time" 
											name="sp_fixture_time[]" 
											class="sp-fixture-time regular-text" 
											style="width: 120px;"
											value=""
										>
										<button type="button" class="button sp-remove-fixture-pair" style="display: none;"><?php esc_html_e( 'Remove', 'sportspress' ); ?></button>
									</div>
								</div>
							</div>
							<button type="button" class="button" id="sp-add-fixture-pair" disabled><?php esc_html_e( '+ Add Another Fixture', 'sportspress' ); ?></button>
							<p class="description">
								<?php esc_html_e( 'Please select a Region or Club/Association filter above to enable team selection.', 'sportspress' ); ?>
							</p>
						</td>
					</tr>
				</tbody>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary button-large">
					<?php esc_html_e( 'Create Fixtures', 'sportspress' ); ?>
				</button>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sp_event' ) ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Cancel', 'sportspress' ); ?>
				</a>
			</p>
		</form>
	</div>

	<style type="text/css">
		.sp-bulk-create-fixtures-form .form-table th {
			width: 150px;
			padding: 20px 10px 20px 0;
			vertical-align: top;
		}
		.sp-bulk-create-fixtures-form .form-table td {
			padding: 15px 10px;
		}
		.sp-bulk-create-fixtures-form .required {
			color: #d63638;
		}
		.sp-bulk-create-fixtures-form textarea {
			font-family: monospace;
			line-height: 1.6;
		}
		.sp-bulk-create-fixtures-form .submit {
			margin-top: 20px;
			padding-top: 20px;
			border-top: 1px solid #ddd;
		}
		.sp-fixture-pair {
			margin-bottom: 10px;
			padding: 10px;
			background: #f9f9f9;
			border: 1px solid #ddd;
			border-radius: 4px;
		}
		.sp-fixture-pair select {
			min-width: 200px;
		}
		.sp-fixture-pair input[type="time"] {
			width: 120px;
		}
		#sp-add-fixture-pair {
			margin-top: 10px;
		}
	</style>
	<script type="text/javascript">
		jQuery(document).ready(function($) {
			var $filterType = $('#sp_team_filter_type');
			var $regionWrapper = $('#sp_team_filter_region_wrapper');
			var $clubWrapper = $('#sp_team_filter_club_wrapper');
			var $regionSelect = $('#sp_team_filter_region');
			var $clubSelect = $('#sp_team_filter_club');
			var $leagueSelect = $('#sp_league');
			var pairIndex = 0;
			
			// Function to filter leagues based on region or club
			function filterLeagues() {
				var regionId = $regionSelect.val();
				var clubId = $clubSelect.val();
				var selectedLeagueId = $leagueSelect.val();
				
				// Show all options first
				$leagueSelect.find('option').show();
				
				if (regionId || clubId) {
					// Hide all options except the placeholder
					$leagueSelect.find('option:not(:first)').hide();
					
					// Show matching leagues
					$leagueSelect.find('option:not(:first)').each(function() {
						var $option = $(this);
						var optionRegionId = $option.data('region-id');
						var isNational = $option.data('is-national') == 1;
						var ownerId = $option.data('owner-id');
						
						var showOption = false;
						
						if (regionId) {
							// Show leagues for this region or national leagues
							if (optionRegionId == regionId || isNational) {
								showOption = true;
							}
						} else if (clubId) {
							// Show leagues owned by this club/association or leagues the club participates in
							var clubLeagueId = $clubSelect.find('option:selected').data('league-id');
							if (ownerId == clubId || (clubLeagueId && $option.val() == clubLeagueId)) {
								showOption = true;
							}
							// Also show national leagues
							if (isNational) {
								showOption = true;
							}
						}
						
						if (showOption) {
							$option.show();
						}
					});
					
					// If selected league is now hidden, clear selection
					if ($leagueSelect.find('option:selected').is(':hidden')) {
						$leagueSelect.val('');
					}
				}
			}
			
			// Function to enable/disable team dropdowns based on filter
			function toggleTeamDropdowns() {
				var regionId = $regionSelect.val();
				var clubId = $clubSelect.val();
				var hasFilter = (regionId || clubId);
				
				// Enable/disable all team dropdowns
				$('.sp-team-select-1, .sp-team-select-2').prop('disabled', !hasFilter);
				
				// Enable/disable add button
				$('#sp-add-fixture-pair').prop('disabled', !hasFilter);
				
				if (hasFilter) {
					filterTeams();
				} else {
					// Clear all selections if filter is removed
					$('.sp-team-select-1, .sp-team-select-2').val('');
				}
			}
			
			// Show/hide filter selectors based on filter type
			$filterType.on('change', function() {
				var filterType = $(this).val();
				if (filterType === 'region') {
					$regionWrapper.show();
					$clubWrapper.hide();
					$clubSelect.val('');
					filterLeagues();
					toggleTeamDropdowns();
				} else if (filterType === 'club') {
					$regionWrapper.hide();
					$clubWrapper.show();
					$regionSelect.val('');
					filterLeagues();
					toggleTeamDropdowns();
				} else {
					$regionWrapper.hide();
					$clubWrapper.hide();
					$regionSelect.val('');
					$clubSelect.val('');
					// Show all leagues when no filter
					$leagueSelect.find('option').show();
					toggleTeamDropdowns();
				}
			});
			
			// Filter leagues when region changes
			$regionSelect.on('change', function() {
				filterLeagues();
				toggleTeamDropdowns();
			});
			
			// Filter leagues when club changes
			$clubSelect.on('change', function() {
				filterLeagues();
				toggleTeamDropdowns();
			});
			
			// Function to filter teams in dropdowns (optionally only for specific selects)
			function filterTeams($targetSelects) {
				var regionId = $regionSelect.val();
				var clubId = $clubSelect.val();
				
				// If no target selects specified, filter all
				var $selects = $targetSelects || $('.sp-team-select-1, .sp-team-select-2');
				
				$selects.each(function() {
					var $select = $(this);
					var selectedValue = $select.val();
					
					// Show all options first
					$select.find('option').show();
					
					if (regionId || clubId) {
						// Hide all options except the placeholder
						$select.find('option:not(:first)').hide();
						
						// Show matching teams
						$select.find('option:not(:first)').each(function() {
							var $option = $(this);
							var optionRegionId = $option.data('region-id');
							var optionClubId = $option.data('club-id');
							
							var showOption = false;
							
							if (regionId) {
								// Show teams for this region
								if (optionRegionId == regionId) {
									showOption = true;
								}
							} else if (clubId) {
								// Show teams for this club/association
								if (optionClubId == clubId) {
									showOption = true;
								}
							}
							
							if (showOption) {
								$option.show();
							}
						});
						
						// Only clear selection if the currently selected option is now hidden
						// and it doesn't match the current filter
						if (selectedValue) {
							var $selectedOption = $select.find('option[value="' + selectedValue + '"]');
							if ($selectedOption.length && $selectedOption.is(':hidden')) {
								// Selected option is now hidden, clear selection
								$select.val('');
							} else if ($selectedOption.length && !$selectedOption.is(':hidden')) {
								// Selected option is still visible, restore it
								$select.val(selectedValue);
							}
						}
					} else {
						// No filter, restore original selection if it existed
						if (selectedValue) {
							$select.val(selectedValue);
						}
					}
				});
			}
			
			// Filter teams when region changes
			$regionSelect.on('change', function() {
				filterTeams();
			});
			
			// Add new fixture pair
			$('#sp-add-fixture-pair').on('click', function() {
				if ($(this).prop('disabled')) {
					return; // Don't add if disabled
				}
				pairIndex++;
				// Clone from the hidden template (always empty, never modified)
				var $template = $('#sp_fixture_pair_template .sp-fixture-pair');
				var $newPair = $template.clone(false, false); // Clone without data and events
				$newPair.attr('data-pair-index', pairIndex);
				$newPair.find('.sp-remove-fixture-pair').show();
				// Enable the dropdowns in the new pair only if filter is set (button is only enabled when filter is set)
				var regionId = $regionSelect.val();
				var clubId = $clubSelect.val();
				var hasFilter = (regionId || clubId);
				var $newSelects = $newPair.find('.sp-team-select-1, .sp-team-select-2');
				$newSelects.prop('disabled', !hasFilter);
				$('#sp_fixture_pairs_container').append($newPair);
				// Only filter the new pair's dropdowns, not all dropdowns
				filterTeams($newSelects);
			});
			
			// Remove fixture pair
			$(document).on('click', '.sp-remove-fixture-pair', function() {
				$(this).closest('.sp-fixture-pair').remove();
				// Show remove button only if more than one pair exists
				if ($('.sp-fixture-pair').length > 1) {
					$('.sp-remove-fixture-pair').show();
				} else {
					$('.sp-remove-fixture-pair').hide();
				}
			});
			
			// Trigger change on page load
			$filterType.trigger('change');
			toggleTeamDropdowns();
		});
	</script>
</div>
