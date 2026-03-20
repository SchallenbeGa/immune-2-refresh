import { Logger } from '@immune/debug/Logger';
import { Bus } from '@immune/events/Bus';

/**
 * The Time Machine.
 * Manages Undo/Redo stacks for the Canvas.
 */
class HistoryStack {
    constructor(limit = 50) {
        this.limit = limit;
        this.undoStack = [];
        this.redoStack = [];
    }

    /**
     * Record a new state/command.
     * @param {Object} command - { undo: Function, redo: Function }
     */
    push(command) {
        // If we are pushing a new action, the redo stack is invalid.
        this.redoStack = [];

        this.undoStack.push(command);
        if (this.undoStack.length > this.limit) {
            this.undoStack.shift();
        }

        Logger.canvas(`History Snapshot. Stack size: ${this.undoStack.length}`);
        Bus.emit('history:change', this.canUndo());
    }

    undo() {
        if (!this.canUndo()) return;

        const cmd = this.undoStack.pop();
        this.redoStack.push(cmd);

        Logger.canvas("Undo Action");
        cmd.undo();
        Bus.emit('history:change', this.canUndo());
    }

    redo() {
        if (!this.canRedo()) return;

        const cmd = this.redoStack.pop();
        this.undoStack.push(cmd);

        Logger.canvas("Redo Action");
        cmd.redo();
        Bus.emit('history:change', this.canUndo());
    }

    canUndo() {
        return this.undoStack.length > 0;
    }

    canRedo() {
        return this.redoStack.length > 0;
    }
}

export const History = new HistoryStack();
