<?php
/**
 * Add Multiple Teams Admin View
 *
 * @var array $results Results from form processing
 * @var array $regions Available regions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
?>

<div class="wrap sportspress sportspress-add-multiple-teams-wrap">
	<h1><?php esc_html_e( 'Add Multiple Teams', 'sportspress' ); ?></h1>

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

	<div class="sp-add-multiple-teams-form" style="max-width: 800px; margin-top: 20px;">
		<form method="post" action="">
			<?php wp_nonce_field( 'sp_add_multiple_teams_action', 'sp_add_multiple_teams' ); ?>

			<table class="form-table">
				<tbody>
					<tr>
						<th scope="row">
							<label for="sp_region"><?php esc_html_e( 'Region', 'sportspress' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<?php if ( ! empty( $regions ) ) : ?>
								<select name="sp_region" id="sp_region" class="regular-text" required style="width: 300px;">
									<option value=""><?php esc_html_e( '&mdash; Select Region &mdash;', 'sportspress' ); ?></option>
									<?php foreach ( $regions as $region_id => $region_name ) : ?>
										<option value="<?php echo esc_attr( $region_id ); ?>" <?php selected( isset( $_POST['sp_region'] ) ? absint( $_POST['sp_region'] ) : 0, $region_id ); ?>>
											<?php echo esc_html( $region_name ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Select the region for all teams.', 'sportspress' ); ?></p>
							<?php else : ?>
								<p class="description" style="color: #d63638;">
									<?php esc_html_e( 'No regions found. Please create a region first.', 'sportspress' ); ?>
									<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=sp_region' ) ); ?>"><?php esc_html_e( 'Add Region', 'sportspress' ); ?></a>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="sp_club_id"><?php esc_html_e( 'Club / Association', 'sportspress' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<?php if ( ! empty( $clubs ) ) : ?>
								<select name="sp_club_id" id="sp_club_id" class="regular-text" required style="width: 300px;">
									<option value=""><?php esc_html_e( '&mdash; Select Club / Association &mdash;', 'sportspress' ); ?></option>
									<?php foreach ( $clubs as $club_id => $club_data ) : ?>
										<option 
											value="<?php echo esc_attr( $club_id ); ?>" 
											data-league-id="<?php echo esc_attr( $club_data['league_id'] ); ?>"
											<?php selected( isset( $_POST['sp_club_id'] ) ? absint( $_POST['sp_club_id'] ) : 0, $club_id ); ?>>
											<?php echo esc_html( $club_data['name'] ); ?> (<?php echo esc_html( $club_data['type'] ); ?>)
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Select the club or association for all teams.', 'sportspress' ); ?></p>
							<?php else : ?>
								<p class="description" style="color: #d63638;">
									<?php esc_html_e( 'No clubs or associations found. Please create one first.', 'sportspress' ); ?>
									<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=sp_club' ) ); ?>"><?php esc_html_e( 'Add Club / Association', 'sportspress' ); ?></a>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr id="sp_league_row" style="display: none;">
						<th scope="row">
							<label for="sp_league_id"><?php esc_html_e( 'League', 'sportspress' ); ?></label>
						</th>
						<td>
							<?php if ( ! empty( $leagues ) ) : ?>
								<select name="sp_league_id" id="sp_league_id" class="regular-text" style="width: 300px;">
									<option value=""><?php esc_html_e( '&mdash; Select League &mdash;', 'sportspress' ); ?></option>
									<?php foreach ( $leagues as $league_term_id => $league_data ) : ?>
										<option 
											value="<?php echo esc_attr( $league_term_id ); ?>" 
											data-region-id="<?php echo esc_attr( $league_data['region_id'] ); ?>"
											data-is-national="<?php echo esc_attr( $league_data['is_national'] ); ?>"
											data-owner-id="<?php echo esc_attr( $league_data['owner_id'] ); ?>"
											<?php selected( isset( $_POST['sp_league_id'] ) ? absint( $_POST['sp_league_id'] ) : 0, $league_term_id ); ?>>
											<?php echo esc_html( $league_data['name'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Select a league for all teams (optional). Leagues are filtered by the selected Region or Club/Association.', 'sportspress' ); ?></p>
							<?php else : ?>
								<p class="description">
									<?php esc_html_e( 'No leagues found.', 'sportspress' ); ?>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="sp_team_names"><?php esc_html_e( 'Team Names', 'sportspress' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<textarea 
								name="sp_team_names" 
								id="sp_team_names" 
								rows="15" 
								cols="50" 
								class="large-text code" 
								required 
								placeholder="<?php esc_attr_e( 'Enter one team name per line&#10;Example:&#10;Team A&#10;Team B&#10;Team C', 'sportspress' ); ?>"
							><?php echo isset( $_POST['sp_team_names'] ) ? esc_textarea( sanitize_textarea_field( wp_unslash( $_POST['sp_team_names'] ) ) ) : ''; ?></textarea>
							<p class="description">
								<?php esc_html_e( 'Enter one team name per line. Teams that already exist will be skipped.', 'sportspress' ); ?>
							</p>
						</td>
					</tr>
				</tbody>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary button-large">
					<?php esc_html_e( 'Create Teams', 'sportspress' ); ?>
				</button>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sp_team' ) ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Cancel', 'sportspress' ); ?>
				</a>
			</p>
		</form>
	</div>

	<style type="text/css">
		.sp-add-multiple-teams-form .form-table th {
			width: 150px;
			padding: 20px 10px 20px 0;
			vertical-align: top;
		}
		.sp-add-multiple-teams-form .form-table td {
			padding: 15px 10px;
		}
		.sp-add-multiple-teams-form .required {
			color: #d63638;
		}
		.sp-add-multiple-teams-form textarea {
			font-family: monospace;
			line-height: 1.6;
		}
		.sp-add-multiple-teams-form .submit {
			margin-top: 20px;
			padding-top: 20px;
			border-top: 1px solid #ddd;
		}
	</style>
	<script type="text/javascript">
		jQuery(document).ready(function($) {
			var $regionSelect = $('#sp_region');
			var $clubSelect = $('#sp_club_id');
			var $leagueRow = $('#sp_league_row');
			var $leagueSelect = $('#sp_league_id');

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
							// We'll need to check the club's league_id from the data attribute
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

			// Show/hide league row and filter leagues when club is selected
			$clubSelect.on('change', function() {
				var selectedClubId = $(this).val();
				var selectedOption = $(this).find('option:selected');
				var leagueId = selectedOption.data('league-id');

				if (selectedClubId) {
					// Show league row
					$leagueRow.show();
					// Filter leagues
					filterLeagues();
					// Pre-select league if club has one
					if (leagueId) {
						$leagueSelect.val(leagueId).trigger('change');
					}
				} else {
					// Hide league row if no club selected
					$leagueRow.hide();
					$leagueSelect.val('');
				}
			});

			// Filter leagues when region changes
			$regionSelect.on('change', function() {
				if ($leagueRow.is(':visible')) {
					filterLeagues();
				}
			});

			// Trigger on page load if club is already selected
			if ($clubSelect.val()) {
				$clubSelect.trigger('change');
			}
		});
	</script>
</div>
