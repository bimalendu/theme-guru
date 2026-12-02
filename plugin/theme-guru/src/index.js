import { createRoot } from '@wordpress/element';
import App from './App';
import './style.scss';

const mount = () => {
	const el = document.getElementById( 'theme-guru-root' );
	if ( el ) {
		createRoot( el ).render( <App /> );
	}
};

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', mount );
} else {
	mount();
}
