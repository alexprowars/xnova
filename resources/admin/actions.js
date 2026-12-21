import { inject, provide, shallowRef } from 'vue';

const actionKey = Symbol('admin.action');

export function provideAction() {
	const action = shallowRef(null);

	provide(actionKey, (config) => {
		action.value = config;
	});

	return action;
}

export function useAction() {
	return inject(actionKey);
}
