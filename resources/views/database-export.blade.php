<ui-header title="Database Export" icon="download" />

<ui-panel>
	<ui-panel-header>
		<ui-heading text="Download a copy of the database" />
		<ui-description text="Exports the whole database as a .sql file for importing into your local site. The file includes user accounts, form submissions and sessions, so store it somewhere safe." />
	</ui-panel-header>

	<ui-card>
		<form method="POST" action="{{ cp_route('utilities.database-export.download') }}">
			@csrf
			<ui-button type="submit" variant="primary" icon="download" text="Download .sql file" />
		</form>
	</ui-card>
</ui-panel>
